<?php
require_once 'config.php';
session_start();

// Ensure user is a student
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized access'], 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['user_id'];
    $course_id = $_POST['course_id'] ?? '';
    $responses = json_decode($_POST['responses'], true); // Expect JSON array of {question_id: value}
    
    try {
        $pdo->beginTransaction();
        
        // Insert main feedback record
        $stmt = $pdo->prepare("INSERT INTO feedback (student_id, course_id) VALUES (?, ?)");
        $stmt->execute([$student_id, $course_id]);
        $feedback_id = $pdo->lastInsertId();
        
        // Insert responses
        $stmt_resp = $pdo->prepare("INSERT INTO feedback_responses (feedback_id, question_id, response_value) VALUES (?, ?, ?)");
        foreach ($responses as $question_id => $value) {
            $stmt_resp->execute([$feedback_id, $question_id, $value]);
        }
        
        $pdo->commit();
        sendJsonResponse(['status' => 'success', 'message' => 'Feedback submitted successfully']);
    } catch (Exception $e) {
        $pdo->rollBack();
        sendJsonResponse(['status' => 'error', 'message' => 'Submission failed'], 500);
    }
}
?>
