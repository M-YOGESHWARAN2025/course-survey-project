<?php
// api/login.php
require_once 'config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON input or Form input
    $input = json_decode(file_get_contents('php://input'), true);
    $username = trim($input['username'] ?? $_POST['username'] ?? '');
    $password = $input['password'] ?? $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        sendJsonResponse(['status' => 'error', 'message' => 'Fields Required'], 400);
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE Username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user) {
        if (strcmp($password, $user['Password']) === 0) {
            $_SESSION['user_id'] = $user['Id'];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['role'] = $user['Role'];
            
            // For student, let's load student details
            if ($user['Role'] === 'student') {
                $studentStmt = $pdo->prepare("SELECT studentname FROM student WHERE studentid = ?");
                $studentStmt->execute([$user['Username']]);
                $student = $studentStmt->fetch();
                $_SESSION['display_name'] = $student ? $student['studentname'] : $user['Username'];
            } elseif ($user['Role'] === 'staff') {
                $staffStmt = $pdo->prepare("SELECT Staffname FROM staff WHERE Staffid = ?");
                $staffStmt->execute([$user['Username']]);
                $staff = $staffStmt->fetch();
                $_SESSION['display_name'] = $staff ? $staff['Staffname'] : $user['Username'];
            } else {
                $_SESSION['display_name'] = 'Administrator';
            }
            
            sendJsonResponse([
                'status' => 'success', 
                'role' => $user['Role'],
                'username' => $user['Username'],
                'displayName' => $_SESSION['display_name']
            ]);
        } else {
            sendJsonResponse(['status' => 'error', 'message' => 'Incorrect Password'], 401);
        }
    } else {
        sendJsonResponse(['status' => 'error', 'message' => 'User Not Found'], 404);
    }
}
?>
