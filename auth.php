<?php
// auth.php - Authentication endpoints

require_once 'config.php';

// User registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $name = $data['name'];
    $email = $data['email'];
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    $role = $data['role'] ?? 'student';
    
    $database = new Config();
    $db = $database->getConnection();
    
    // Check if email already exists
    $checkQuery = "SELECT id FROM users WHERE email = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$email]);
    
    if ($checkStmt->rowCount() > 0) {
        http_response_code(409);
        echo json_encode(array("message" => "Email already exists."));
        exit();
    }
    
    // Insert new user
    $query = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$name, $email, $password, $role])) {
        $user_id = $db->lastInsertId();
        
        // Get the newly created user
        $query = "SELECT id, name, email, role FROM users WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        
        http_response_code(201);
        echo json_encode(array(
            "message" => "User was successfully registered.",
            "user" => $user
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to register user."));
    }
}

// User login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $email = $data['email'];
    $password = $data['password'];
    
    $database = new Config();
    $db = $database->getConnection();
    
    $query = "SELECT id, name, email, password, role FROM users WHERE email = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() == 1) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $id = $row['id'];
        $name = $row['name'];
        $email = $row['email'];
        $hashed_password = $row['password'];
        $role = $row['role'];
        
        if (password_verify($password, $hashed_password)) {
            // Set session variables
            $_SESSION['user_id'] = $id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $role;
            
            http_response_code(200);
            echo json_encode(array(
                "message" => "Successful login.",
                "user" => array(
                    "id" => $id,
                    "name" => $name,
                    "email" => $email,
                    "role" => $role
                )
            ));
        } else {
            http_response_code(401);
            echo json_encode(array("message" => "Login failed. Incorrect password."));
        }
    } else {
        http_response_code(401);
        echo json_encode(array("message" => "Login failed. User not found."));
    }
}

// User logout
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'logout') {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
    
    http_response_code(200);
    echo json_encode(array("message" => "Successfully logged out."));
}

// Check if user is logged in
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'check') {
    if (isset($_SESSION['user_id'])) {
        http_response_code(200);
        echo json_encode(array(
            "loggedIn" => true,
            "user" => array(
                "id" => $_SESSION['user_id'],
                "name" => $_SESSION['user_name'],
                "email" => $_SESSION['user_email'],
                "role" => $_SESSION['user_role']
            )
        ));
    } else {
        http_response_code(200);
        echo json_encode(array("loggedIn" => false));
    }
}
?>