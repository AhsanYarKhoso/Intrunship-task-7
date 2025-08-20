<?php
// enroll.php - Enrollment endpoints

require_once 'config.php';

// Check if user is logged in
function checkStudentAuth() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'student') {
        http_response_code(401);
        echo json_encode(array("message" => "Unauthorized access. Student login required."));
        exit();
    }
}

// Enroll in a course
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['id'])) {
    checkStudentAuth();
    
    $courseId = $_GET['id'];
    $studentId = $_SESSION['user_id'];
    
    $database = new Config();
    $db = $database->getConnection();
    
    // Check if already enrolled
    $checkQuery = "SELECT id FROM enrollments WHERE course_id = ? AND student_id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$courseId, $studentId]);
    
    if ($checkStmt->rowCount() > 0) {
        http_response_code(409);
        echo json_encode(array("message" => "You are already enrolled in this course."));
        exit();
    }
    
    // Check if course exists
    $courseQuery = "SELECT id FROM courses WHERE id = ?";
    $courseStmt = $db->prepare($courseQuery);
    $courseStmt->execute([$courseId]);
    
    if ($courseStmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(array("message" => "Course not found."));
        exit();
    }
    
    // Enroll the student
    $query = "INSERT INTO enrollments (course_id, student_id) VALUES (?, ?)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$courseId, $studentId])) {
        http_response_code(201);
        echo json_encode(array("message" => "Successfully enrolled in the course."));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to enroll in the course."));
    }
}

// Update progress (mark lesson as completed)
if ($_SERVER['REQUEST_METHOD'] == 'PUT' && isset($_GET['course_id']) && isset($_GET['lesson_id'])) {
    checkStudentAuth();
    
    $courseId = $_GET['course_id'];
    $lessonId = $_GET['lesson_id'];
    $studentId = $_SESSION['user_id'];
    
    $database = new Config();
    $db = $database->getConnection();
    
    // Check if enrolled
    $enrollmentQuery = "SELECT * FROM enrollments WHERE course_id = ? AND student_id = ?";
    $enrollmentStmt = $db->prepare($enrollmentQuery);
    $enrollmentStmt->execute([$courseId, $studentId]);
    
    if ($enrollmentStmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(array("message" => "You are not enrolled in this course."));
        exit();
    }
    
    $enrollment = $enrollmentStmt->fetch(PDO::FETCH_ASSOC);
    $completedLessons = $enrollment['completed_lessons'];
    
    // Check if lesson already completed
    $completedArray = explode(',', $completedLessons);
    if (in_array($lessonId, $completedArray)) {
        http_response_code(200);
        echo json_encode(array("message" => "Lesson already marked as completed."));
        exit();
    }
    
    // Add lesson to completed lessons
    if (!empty($completedLessons)) {
        $completedLessons .= "," . $lessonId;
    } else {
        $completedLessons = $lessonId;
    }
    
    // Calculate progress
    $totalLessonsQuery = "SELECT COUNT(*) as total FROM lessons WHERE course_id = ?";
    $totalLessonsStmt = $db->prepare($totalLessonsQuery);
    $totalLessonsStmt->execute([$courseId]);
    $totalLessons = $totalLessonsStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $completedCount = count(explode(',', $completedLessons));
    $progress = ($completedCount / $totalLessons) * 100;
    
    // Update enrollment
    $updateQuery = "UPDATE enrollments SET completed_lessons = ?, progress = ? WHERE course_id = ? AND student_id = ?";
    $updateStmt = $db->prepare($updateQuery);
    
    if ($updateStmt->execute([$completedLessons, $progress, $courseId, $studentId])) {
        http_response_code(200);
        echo json_encode(array(
            "message" => "Progress updated successfully.",
            "progress" => $progress
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to update progress."));
    }
}
?>