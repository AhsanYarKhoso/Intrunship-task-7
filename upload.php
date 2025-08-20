<?php
// upload.php - File upload endpoint

require_once 'config.php';

// Check if user is logged in as instructor
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'instructor') {
    http_response_code(401);
    echo json_encode(array("message" => "Unauthorized access. Instructor login required."));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['video'])) {
    $target_dir = "../uploads/videos/";
    
    // Create uploads directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $original_name = basename($_FILES["video"]["name"]);
    $file_extension = pathinfo($original_name, PATHINFO_EXTENSION);
    
    // Generate a unique filename to prevent overwriting
    $unique_name = time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $unique_name;
    
    // Check file size (limit to 500MB)
    if ($_FILES["video"]["size"] > 500000000) {
        http_response_code(413);
        echo json_encode(array("message" => "File is too large. Maximum size is 500MB."));
        exit();
    }
    
    // Allow certain file formats
    $allowed_extensions = array("mp4", "avi", "mov", "wmv", "flv", "webm");
    if (!in_array(strtolower($file_extension), $allowed_extensions)) {
        http_response_code(415);
        echo json_encode(array("message" => "Only video files are allowed (MP4, AVI, MOV, WMV, FLV, WEBM)."));
        exit();
    }
    
    // Try to upload file
    if (move_uploaded_file($_FILES["video"]["tmp_name"], $target_file)) {
        http_response_code(200);
        echo json_encode(array(
            "message" => "File uploaded successfully.",
            "file_url" => "uploads/videos/" . $unique_name
        ));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Error uploading file."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "No file uploaded."));
}
?>