<?php
// api/api_staff.php
require_once 'config.php';
session_start();

// Ensure user is staff
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized access'], 403);
}

$action = $_GET['action'] ?? '';
$staffId = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'courses') {
        try {
            $stmt = $pdo->prepare("SELECT Courseid as id, Coursename as name FROM course WHERE Staffid = ?");
            $stmt->execute([$staffId]);
            $courses = $stmt->fetchAll();
            sendJsonResponse(['status' => 'success', 'courses' => $courses]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'analytics') {
        $course_id = $_GET['course_id'] ?? 'all';
        try {
            // Build query to fetch average rating of questions for staff's courses
            $query = "
                SELECT 
                    q.Id as question_id,
                    q.Question_text as question_text,
                    AVG(CASE f.Opton
                        WHEN 'Excellent' THEN 5
                        WHEN 'Very Good' THEN 4
                        WHEN 'Good' THEN 3
                        WHEN 'Not Bad' THEN 2
                        ELSE 0
                    END) as average_rating,
                    COUNT(f.Id) as response_count
                FROM question q
                JOIN course c ON q.courseid = c.Courseid
                LEFT JOIN feedback f ON q.Id = f.Questionid
                WHERE c.Staffid = ?
            ";
            
            $params = [$staffId];
            if ($course_id !== 'all') {
                $query .= " AND q.courseid = ?";
                $params[] = $course_id;
            }
            
            $query .= " GROUP BY q.Id, q.Question_text";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
            
            // Format rating averages to 1 decimal place
            foreach ($results as &$row) {
                $row['average_rating'] = $row['response_count'] > 0 ? round($row['average_rating'], 1) : 0;
            }
            
            sendJsonResponse(['status' => 'success', 'data' => $results]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'comments') {
        $course_id = $_GET['course_id'] ?? 'all';
        try {
            $query = "
                SELECT 
                    f.studentid,
                    f.Opton as response_value,
                    q.Question_text,
                    q.courseid
                FROM feedback f
                JOIN question q ON f.Questionid = q.Id
                JOIN course c ON q.courseid = c.Courseid
                WHERE c.Staffid = ?
            ";
            
            $params = [$staffId];
            if ($course_id !== 'all') {
                $query .= " AND q.courseid = ?";
                $params[] = $course_id;
            }
            
            $query .= " ORDER BY f.Id DESC LIMIT 30";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $comments = $stmt->fetchAll();
            
            sendJsonResponse(['status' => 'success', 'comments' => $comments]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'questions') {
        try {
            // Fetch all questions for courses taught by this staff member
            $stmt = $pdo->prepare("
                SELECT q.Id as id, q.Question_text as text, q.courseid, c.Coursename as course_name 
                FROM question q 
                JOIN course c ON q.courseid = c.Courseid 
                WHERE c.Staffid = ?
                ORDER BY q.courseid, q.Id
            ");
            $stmt->execute([$staffId]);
            $questions = $stmt->fetchAll();
            
            sendJsonResponse(['status' => 'success', 'questions' => $questions]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'submission_status') {
        $course_id = $_GET['course_id'] ?? '';
        if (empty($course_id)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Course ID is required'], 400);
        }
        try {
            // Verify this course belongs to the staff member
            $stmt = $pdo->prepare("SELECT Deptid, course_type, year FROM course WHERE Courseid = ? AND Staffid = ?");
            $stmt->execute([$course_id, $staffId]);
            $courseInfo = $stmt->fetch();
            if (!$courseInfo) {
                sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized course assignment or course not found'], 403);
            }
            
            $deptId = $courseInfo['Deptid'];
            $courseType = $courseInfo['course_type'];
            $courseYear = (int) $courseInfo['year'];
            
            // Get all students in the department and calculate their submission status
            $stmt = $pdo->prepare("
                SELECT 
                    s.studentid as username,
                    s.studentname as display_name,
                    s.class,
                    CASE WHEN EXISTS (
                        SELECT 1 
                        FROM feedback f 
                        JOIN question q ON f.Questionid = q.Id 
                        WHERE f.studentid = s.studentid AND q.courseid = ?
                    ) THEN 1 ELSE 0 END as submitted
                FROM student s
                WHERE s.Deptid = ?
                ORDER BY s.studentid
            ");
            $stmt->execute([$course_id, $deptId]);
            $allStudents = $stmt->fetchAll();
            
            // Filter students matching the course type and year dynamically
            $matchingStudents = [];
            foreach ($allStudents as $s) {
                $class = $s['class'];
                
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
                
                if ($type === $courseType && $year === $courseYear) {
                    $matchingStudents[] = $s;
                }
            }
            
            sendJsonResponse(['status' => 'success', 'students' => $matchingStudents]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}

elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'add_question') {
        $course_id = $input['course_id'] ?? '';
        $question_text = trim($input['question_text'] ?? '');
        
        if (empty($course_id) || empty($question_text)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Course ID and Question Text are required'], 400);
        }
        
        try {
            // Verify this course belongs to the staff member
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM course WHERE Courseid = ? AND Staffid = ?");
            $stmt->execute([$course_id, $staffId]);
            if ($stmt->fetchColumn() == 0) {
                sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized course assignment'], 403);
            }
            
            $stmt = $pdo->prepare("INSERT INTO question (courseid, Question_text, Role) VALUES (?, ?, 'student')");
            $stmt->execute([$course_id, $question_text]);
            
            sendJsonResponse(['status' => 'success', 'message' => 'Question added successfully']);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'edit_question') {
        $id = $input['id'] ?? '';
        $question_text = trim($input['question_text'] ?? '');
        
        if (empty($id) || empty($question_text)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Question ID and Text are required'], 400);
        }
        
        try {
            // Verify this question belongs to a course taught by this staff member
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM question q
                JOIN course c ON q.courseid = c.Courseid
                WHERE q.Id = ? AND c.Staffid = ?
            ");
            $stmt->execute([$id, $staffId]);
            if ($stmt->fetchColumn() == 0) {
                sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized action'], 403);
            }
            
            $stmt = $pdo->prepare("UPDATE question SET Question_text = ? WHERE Id = ?");
            $stmt->execute([$question_text, $id]);
            
            sendJsonResponse(['status' => 'success', 'message' => 'Question updated successfully']);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'delete_question') {
        $id = $input['id'] ?? '';
        
        if (empty($id)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Question ID is required'], 400);
        }
        
        try {
            // Verify this question belongs to a course taught by this staff member
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM question q
                JOIN course c ON q.courseid = c.Courseid
                WHERE q.Id = ? AND c.Staffid = ?
            ");
            $stmt->execute([$id, $staffId]);
            if ($stmt->fetchColumn() == 0) {
                sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized action'], 403);
            }
            
            $pdo->beginTransaction();
            // First delete references in feedback
            $stmt = $pdo->prepare("DELETE FROM feedback WHERE Questionid = ?");
            $stmt->execute([$id]);
            
            // Delete the question
            $stmt = $pdo->prepare("DELETE FROM question WHERE Id = ?");
            $stmt->execute([$id]);
            
            $pdo->commit();
            sendJsonResponse(['status' => 'success', 'message' => 'Question deleted successfully']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
?>
