<?php
// my-courses.php - Get student's enrolled courses

require_once 'config.php';

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'student') {
    http_response_code(401);
    echo json_encode(array("message" => "Unauthorized access. Student login required."));
    exit();
}

$studentId = $_SESSION['user_id'];

$database = new Config();
$db = $database->getConnection();

// Get enrolled courses with progress
$query = "SELECT c.*, e.progress, e.enrolled_at, u.name as instructor_name 
          FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          JOIN users u ON c.instructor_id = u.id 
          WHERE e.student_id = ? 
          ORDER BY e.enrolled_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$studentId]);

$courses = array();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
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
?>