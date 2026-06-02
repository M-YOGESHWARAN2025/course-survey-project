<?php
// api/api_student.php
require_once 'config.php';
session_start();

// Ensure user is a student
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized access'], 403);
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'courses') {
        $username = $_SESSION['username']; // student ID
        
        try {
            // Get student's department and class
            $stmt = $pdo->prepare("SELECT Deptid, class FROM student WHERE studentid = ?");
            $stmt->execute([$username]);
            $student = $stmt->fetch();
            
            if (!$student) {
                sendJsonResponse(['status' => 'error', 'message' => 'Student record not found'], 404);
            }
            
            $deptId = $student['Deptid'];
            $class = $student['class'];
            
            // Parse student's class to determine UG/PG level and year
            $type = 'UG';
            $year = 1;
            if (stripos($class, 'M.Sc') !== false || stripos($class, 'M.C.A') !== false || stripos($class, 'M.B.A') !== false || stripos($class, 'PG') !== false) {
                $type = 'PG';
            }
            
            if (stripos($class, 'III') === 0 || stripos($class, 'III ') !== false) {
                $year = 3;
            } elseif (stripos($class, 'II') === 0 || stripos($class, 'II ') !== false) {
                $year = 2;
            } elseif (stripos($class, 'I') === 0 || stripos($class, 'I ') !== false) {
                $year = 1;
            }
            
            // Get courses matching student's department, course type, and year
            $stmt = $pdo->prepare("
                SELECT c.Courseid as id, c.Coursename as name, s.Staffname as instructor 
                FROM course c
                LEFT JOIN staff s ON c.Staffid = s.Staffid
                WHERE c.Deptid = ? AND c.course_type = ? AND c.year = ?
            ");
            $stmt->execute([$deptId, $type, $year]);
            $courses = $stmt->fetchAll();
            
            // Check submission status for each course
            // Submission is complete if the student has answers for this course's questions in the feedback table
            $statusStmt = $pdo->prepare("
                SELECT COUNT(*) as cnt 
                FROM feedback f 
                JOIN question q ON f.Questionid = q.Id 
                WHERE f.studentid = ? AND q.courseid = ?
            ");
            
            foreach ($courses as &$course) {
                $statusStmt->execute([$username, $course['id']]);
                $count = $statusStmt->fetch()['cnt'];
                $course['submitted'] = ($count > 0);
            }
            
            sendJsonResponse(['status' => 'success', 'courses' => $courses]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'questions') {
        $course_id = $_GET['course_id'] ?? '';
        if (empty($course_id)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Course ID required'], 400);
        }
        
        try {
            $stmt = $pdo->prepare("SELECT Id as id, Question_text as text, Role as role FROM question WHERE courseid = ?");
            $stmt->execute([$course_id]);
            $questions = $stmt->fetchAll();
            
            sendJsonResponse(['status' => 'success', 'questions' => $questions]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}

elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'submit') {
        // Parse input
        $input = json_decode(file_get_contents('php://input'), true);
        $course_id = $input['course_id'] ?? '';
        $responses = $input['responses'] ?? []; // Map of question_id => option_value
        $username = $_SESSION['username'];
        
        if (empty($course_id) || empty($responses)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Invalid feedback submission data'], 400);
        }
        
        try {
            // Check if already submitted
            $checkStmt = $pdo->prepare("
                SELECT COUNT(*) as cnt 
                FROM feedback f
                JOIN question q ON f.Questionid = q.Id
                WHERE f.studentid = ? AND q.courseid = ?
            ");
            $checkStmt->execute([$username, $course_id]);
            $exists = $checkStmt->fetch()['cnt'] > 0;
            
            if ($exists) {
                sendJsonResponse(['status' => 'error', 'message' => 'Feedback Already Submitted'], 400);
            }
            
            $pdo->beginTransaction();
            
            $insertStmt = $pdo->prepare("INSERT INTO feedback (studentid, Questionid, Opton) VALUES (?, ?, ?)");
            
            foreach ($responses as $question_id => $opton) {
                // Ensure option is one of the valid enum values
                if (!in_array($opton, ['Excellent', 'Very Good', 'Good', 'Not Bad'])) {
                    $opton = 'Good'; // Default fallback
                }
                $insertStmt->execute([$username, $question_id, $opton]);
            }
            
            $pdo->commit();
            sendJsonResponse(['status' => 'success', 'message' => 'Feedback saved in database']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
?>
