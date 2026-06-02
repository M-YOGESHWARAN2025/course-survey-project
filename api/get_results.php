<?php
require_once 'config.php';
session_start();

// Ensure user is staff or admin
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['staff', 'admin'])) {
    sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized access'], 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $course_id = $_GET['course_id'] ?? 'all';
    
    // Aggregation query for rating questions
    $query = "
        SELECT 
            q.id as question_id,
            q.question_text,
            AVG(CAST(fr.response_value AS DECIMAL)) as average_rating,
            COUNT(fr.id) as response_count
        FROM questions q
        JOIN feedback_responses fr ON q.id = fr.question_id
        JOIN feedback f ON fr.feedback_id = f.id
        WHERE q.question_type = 'rating'
    ";
    
    $params = [];
    if ($course_id !== 'all') {
        $query .= " AND f.course_id = ?";
        $params[] = $course_id;
    }
    
    $query .= " GROUP BY q.id, q.question_text";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
    
    sendJsonResponse(['status' => 'success', 'data' => $results]);
}
?>
