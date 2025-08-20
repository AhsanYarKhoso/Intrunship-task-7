<?php
// lessons.php - Lesson management endpoints

require_once 'config.php';

// Check if user is logged in and has the required role
function checkInstructorAuth() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'instructor') {
        http_response_code(401);
        echo json_encode(array("message" => "Unauthorized access. Instructor login required."));
        exit();
    }
}

// Add lesson to a course (Instructor only)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    checkInstructorAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $courseId = $data['course_id'];
    $title = $data['title'];
    $videoUrl = $data['video_url'];
    $duration = $data['duration'];
    
    // Get the next sort order
    $database = new Config();
    $db = $database->getConnection();
    
    $sortOrderQuery = "SELECT MAX(sort_order) as max_order FROM lessons WHERE course_id = ?";
    $sortOrderStmt = $db->prepare($sortOrderQuery);
    $sortOrderStmt->execute([$courseId]);
    $sortOrder = $sortOrderStmt->fetch(PDO::FETCH_ASSOC)['max_order'] + 1;
    
    // Check if the course belongs to the current instructor
    $checkQuery = "SELECT id FROM courses WHERE id = ? AND instructor_id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$courseId, $_SESSION['user_id']]);
    
    if ($checkStmt->rowCount() == 0) {
        http_response_code(403);
        echo json_encode(array("message" => "You can only add lessons to your own courses."));
        exit();
    }
    
    // Insert the lesson
    $query = "INSERT INTO lessons (course_id, title, video_url, duration, sort_order) VALUES (?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$courseId, $title, $videoUrl, $duration, $sortOrder])) {
        $lesson_id = $db->lastInsertId();
        
        http_response_code(201);
        echo json_encode(array(
            "message" => "Lesson was successfully added.",
            "lesson_id" => $lesson_id
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to add lesson."));
    }
}

// Update lesson (Instructor only)
if ($_SERVER['REQUEST_METHOD'] == 'PUT' && isset($_GET['id'])) {
    checkInstructorAuth();
    
    $lessonId = $_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    $database = new Config();
    $db = $database->getConnection();
    
    // Check if the lesson belongs to a course owned by the current instructor
    $checkQuery = "SELECT c.id FROM lessons l 
                   JOIN courses c ON l.course_id = c.id 
                   WHERE l.id = ? AND c.instructor_id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$lessonId, $_SESSION['user_id']]);
    
    if ($checkStmt->rowCount() == 0) {
        http_response_code(403);
        echo json_encode(array("message" => "You can only update lessons in your own courses."));
        exit();
    }
    
    $title = $data['title'];
    $videoUrl = $data['video_url'];
    $duration = $data['duration'];
    
    $query = "UPDATE lessons SET title = ?, video_url = ?, duration = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$title, $videoUrl, $duration, $lessonId])) {
        http_response_code(200);
        echo json_encode(array("message" => "Lesson was successfully updated."));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to update lesson."));
    }
}

// Delete lesson (Instructor only)
if ($_SERVER['REQUEST_METHOD'] == 'DELETE' && isset($_GET['id'])) {
    checkInstructorAuth();
    
    $lessonId = $_GET['id'];
    
    $database = new Config();
    $db = $database->getConnection();
    
    // Check if the lesson belongs to a course owned by the current instructor
    $checkQuery = "SELECT c.id FROM lessons l 
                   JOIN courses c ON l.course_id = c.id 
                   WHERE l.id = ? AND c.instructor_id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$lessonId, $_SESSION['user_id']]);
    
    if ($checkStmt->rowCount() == 0) {
        http_response_code(403);
        echo json_encode(array("message" => "You can only delete lessons from your own courses."));
        exit();
    }
    
    $query = "DELETE FROM lessons WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$lessonId])) {
        http_response_code(200);
        echo json_encode(array("message" => "Lesson was successfully deleted."));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to delete lesson."));
    }
}
?>