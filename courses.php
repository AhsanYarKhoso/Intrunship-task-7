<?php
// courses.php - Course management endpoints

require_once 'config.php';

// Check if user is logged in and has the required role
function checkAuth($requiredRole = null) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(array("message" => "Unauthorized access. Please login."));
        exit();
    }
    
    if ($requiredRole && $_SESSION['user_role'] != $requiredRole) {
        http_response_code(403);
        echo json_encode(array("message" => "Insufficient permissions."));
        exit();
    }
}

// Get all courses
if ($_SERVER['REQUEST_METHOD'] == 'GET' && !isset($_GET['id'])) {
    $database = new Config();
    $db = $database->getConnection();
    
    $query = "SELECT c.*, u.name as instructor_name FROM courses c 
              JOIN users u ON c.instructor_id = u.id 
              ORDER BY c.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $courses = array();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Get enrollment status for logged in user
        if (isset($_SESSION['user_id'])) {
            $enrollmentQuery = "SELECT * FROM enrollments WHERE course_id = ? AND student_id = ?";
            $enrollmentStmt = $db->prepare($enrollmentQuery);
            $enrollmentStmt->execute([$row['id'], $_SESSION['user_id']]);
            $row['is_enrolled'] = $enrollmentStmt->rowCount() > 0;
        } else {
            $row['is_enrolled'] = false;
        }
        
        // Get lessons count
        $lessonsQuery = "SELECT COUNT(*) as lessons_count FROM lessons WHERE course_id = ?";
        $lessonsStmt = $db->prepare($lessonsQuery);
        $lessonsStmt->execute([$row['id']]);
        $lessonsCount = $lessonsStmt->fetch(PDO::FETCH_ASSOC);
        $row['lessons_count'] = $lessonsCount['lessons_count'];
        
        $courses[] = $row;
    }
    
    http_response_code(200);
    echo json_encode($courses);
}

// Get single course details
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['id'])) {
    $database = new Config();
    $db = $database->getConnection();
    
    $courseId = $_GET['id'];
    
    $query = "SELECT c.*, u.name as instructor_name FROM courses c 
              JOIN users u ON c.instructor_id = u.id 
              WHERE c.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$courseId]);
    
    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(array("message" => "Course not found."));
        exit();
    }
    
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get lessons for this course
    $lessonsQuery = "SELECT * FROM lessons WHERE course_id = ? ORDER BY sort_order";
    $lessonsStmt = $db->prepare($lessonsQuery);
    $lessonsStmt->execute([$courseId]);
    $lessons = $lessonsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $course['lessons'] = $lessons;
    
    // Check if user is enrolled
    if (isset($_SESSION['user_id'])) {
        $enrollmentQuery = "SELECT * FROM enrollments WHERE course_id = ? AND student_id = ?";
        $enrollmentStmt = $db->prepare($enrollmentQuery);
        $enrollmentStmt->execute([$courseId, $_SESSION['user_id']]);
        
        if ($enrollmentStmt->rowCount() > 0) {
            $enrollment = $enrollmentStmt->fetch(PDO::FETCH_ASSOC);
            $course['enrollment'] = $enrollment;
        }
    }
    
    http_response_code(200);
    echo json_encode($course);
}

// Add new course (Instructor only)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    checkAuth('instructor');
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $title = $data['title'];
    $description = $data['description'];
    $category = $data['category'];
    $instructor_id = $_SESSION['user_id'];
    
    $database = new Config();
    $db = $database->getConnection();
    
    $query = "INSERT INTO courses (title, description, category, instructor_id) VALUES (?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$title, $description, $category, $instructor_id])) {
        $course_id = $db->lastInsertId();
        
        http_response_code(201);
        echo json_encode(array(
            "message" => "Course was successfully created.",
            "course_id" => $course_id
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to create course."));
    }
}

// Update course (Instructor only)
if ($_SERVER['REQUEST_METHOD'] == 'PUT' && isset($_GET['id'])) {
    checkAuth('instructor');
    
    $courseId = $_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check if the course belongs to the current instructor
    $database = new Config();
    $db = $database->getConnection();
    
    $checkQuery = "SELECT id FROM courses WHERE id = ? AND instructor_id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$courseId, $_SESSION['user_id']]);
    
    if ($checkStmt->rowCount() == 0) {
        http_response_code(403);
        echo json_encode(array("message" => "You can only update your own courses."));
        exit();
    }
    
    $title = $data['title'];
    $description = $data['description'];
    $category = $data['category'];
    
    $query = "UPDATE courses SET title = ?, description = ?, category = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$title, $description, $category, $courseId])) {
        http_response_code(200);
        echo json_encode(array("message" => "Course was successfully updated."));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to update course."));
    }
}

// Delete course (Instructor only)
if ($_SERVER['REQUEST_METHOD'] == 'DELETE' && isset($_GET['id'])) {
    checkAuth('instructor');
    
    $courseId = $_GET['id'];
    
    // Check if the course belongs to the current instructor
    $database = new Config();
    $db = $database->getConnection();
    
    $checkQuery = "SELECT id FROM courses WHERE id = ? AND instructor_id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$courseId, $_SESSION['user_id']]);
    
    if ($checkStmt->rowCount() == 0) {
        http_response_code(403);
        echo json_encode(array("message" => "You can only delete your own courses."));
        exit();
    }
    
    $query = "DELETE FROM courses WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$courseId])) {
        http_response_code(200);
        echo json_encode(array("message" => "Course was successfully deleted."));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to delete course."));
    }
}
?>