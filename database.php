<?php
// Database configuration
$db_server = "localhost:3307";
$db_user = "root";
$db_pass = "APassword";
$db_name = "ietiregistrytest";

// Create connection
$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Function to sanitize input data
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to hash password
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Function to check if studentname exists
function studentname_exists($conn, $studentname) {
    $stmt = $conn->prepare("SELECT studentname FROM ietistudents WHERE studentname = ?");
    $stmt->bind_param("s", $studentname);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result->num_rows > 0;
}

// Function to check if email exists
function email_exists($conn, $email) {
    $stmt = $conn->prepare("SELECT email FROM ietistudents WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result->num_rows > 0;
}

// Function to register new user
function register_user($conn, $studentname, $email, $password) {
    // Check if studentname already exists
    if (studentname_exists($conn, $studentname)) {
        return array("success" => false, "message" => "Student name already exists!");
    }
    
    // Check if email already exists
    if (email_exists($conn, $email)) {
        return array("success" => false, "message" => "Email already exists!");
    }
    
    // Hash the password
    $hashed_password = hash_password($password);
    
    // Insert user into database
    $stmt = $conn->prepare("INSERT INTO ietistudents (studentname, email, password, registry_date) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("sss", $studentname, $email, $hashed_password);
    
    if ($stmt->execute()) {
        $stmt->close();
        return array("success" => true, "message" => "Registration successful!");
    } else {
        $stmt->close();
        return array("success" => false, "message" => "Registration failed. Please try again.");
    }
}

// Function to login user
function login_user($conn, $studentname, $password) {
    $stmt = $conn->prepare("SELECT studentname, email, password, registry_date FROM ietistudents WHERE studentname = ?");
    $stmt->bind_param("s", $studentname);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (verify_password($password, $user['password'])) {
            $stmt->close();
            return array("success" => true, "message" => "Login successful!", "user" => $user);
        } else {
            $stmt->close();
            return array("success" => false, "message" => "Invalid password!");
        }
    } else {
        $stmt->close();
        return array("success" => false, "message" => "Student not found!");
    }
}

// Close connection function
function close_connection($conn) {
    $conn->close();
}
?>
