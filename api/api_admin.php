<?php
// api/api_admin.php
require_once 'config.php';
session_start();

// Ensure user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    sendJsonResponse(['status' => 'error', 'message' => 'Unauthorized access'], 403);
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'stats') {
        try {
            // Count total students
            $stmt = $pdo->query("SELECT COUNT(*) FROM student");
            $totalStudents = (int) $stmt->fetchColumn();
            
            // Count active courses
            $stmt = $pdo->query("SELECT COUNT(*) FROM course");
            $totalCourses = (int) $stmt->fetchColumn();
            
            // Count feedbacks submitted (distinct student-course pairs)
            $stmt = $pdo->query("
                SELECT COUNT(DISTINCT f.studentid, q.courseid) 
                FROM feedback f 
                JOIN question q ON f.Questionid = q.Id
            ");
            $totalFeedbacks = (int) $stmt->fetchColumn();
            
            sendJsonResponse([
                'status' => 'success',
                'stats' => [
                    'students' => $totalStudents,
                    'courses' => $totalCourses,
                    'feedbacks' => $totalFeedbacks
                ]
            ]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'tracking') {
        try {
            // Fetch list of students with submitted course count
            $stmt = $pdo->query("
                SELECT 
                    s.studentid as username,
                    s.studentname as display_name,
                    s.class,
                    s.Deptid as dept_id,
                    'student' as role,
                    (SELECT COUNT(DISTINCT q.courseid) 
                     FROM feedback f 
                     JOIN question q ON f.Questionid = q.Id 
                     WHERE f.studentid = s.studentid) as submitted_count
                FROM student s
                ORDER BY s.studentid
            ");
            $trackingData = $stmt->fetchAll();
            
            // Dynamically calculate the matching course total for each student
            foreach ($trackingData as &$u) {
                $class = $u['class'];
                $deptId = $u['dept_id'];
                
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
                $cStmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM course 
                    WHERE Deptid = ? AND course_type = ? AND year = ?
                ");
                $cStmt->execute([$deptId, $type, $year]);
                $u['total_courses'] = (int) $cStmt->fetchColumn();
            }
            
            sendJsonResponse([
                'status' => 'success',
                'users' => $trackingData
            ]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'courses_list') {
        try {
            $stmt = $pdo->query("
                SELECT 
                    c.Courseid as id,
                    c.Coursename as name,
                    c.Deptid as dept_id,
                    d.deptname as dept_name,
                    c.Semester as semester,
                    c.course_type,
                    c.year,
                    c.Staffid as staff_id,
                    s.Staffname as staff_name
                FROM course c
                LEFT JOIN department d ON c.Deptid = d.deptid
                LEFT JOIN staff s ON c.Staffid = s.Staffid
                ORDER BY c.course_type DESC, c.year ASC, c.Courseid ASC
            ");
            sendJsonResponse(['status' => 'success', 'courses' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'users_list') {
        try {
            $stmt = $pdo->query("
                SELECT 
                    u.Id as id,
                    u.Username as username,
                    u.Password as password,
                    u.Role as role,
                    CASE 
                        WHEN u.Role = 'student' THEN s.studentname
                        WHEN u.Role = 'staff' THEN st.Staffname
                        ELSE 'Administrator'
                    END as display_name,
                    CASE 
                        WHEN u.Role = 'student' THEN s.class
                        ELSE ''
                    END as class,
                    CASE 
                        WHEN u.Role = 'student' THEN s.Deptid
                        WHEN u.Role = 'staff' THEN st.Deptid
                        ELSE ''
                    END as dept_id
                FROM users u
                LEFT JOIN student s ON u.Username = s.studentid AND u.Role = 'student'
                LEFT JOIN staff st ON u.Username = st.Staffid AND u.Role = 'staff'
                ORDER BY u.Role ASC, u.Username ASC
            ");
            sendJsonResponse(['status' => 'success', 'users' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'staff_list') {
        try {
            $stmt = $pdo->query("SELECT Staffid as id, Staffname as name, Deptid as dept_id FROM staff ORDER BY Staffname");
            sendJsonResponse(['status' => 'success', 'staff' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'departments_list') {
        try {
            $stmt = $pdo->query("SELECT deptid as id, deptname as name FROM department ORDER BY deptname");
            sendJsonResponse(['status' => 'success', 'departments' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'all_analytics') {
        $course_id = $_GET['course_id'] ?? 'all';
        try {
            $query = "
                SELECT 
                    q.Id as question_id,
                    q.Question_text as question_text,
                    q.courseid,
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
            ";
            
            $params = [];
            if ($course_id !== 'all') {
                $query .= " WHERE q.courseid = ?";
                $params[] = $course_id;
            }
            
            $query .= " GROUP BY q.Id, q.Question_text, q.courseid";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
            
            foreach ($results as &$row) {
                $row['average_rating'] = $row['response_count'] > 0 ? round($row['average_rating'], 1) : 0;
            }
            
            sendJsonResponse(['status' => 'success', 'data' => $results]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'all_comments') {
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
            ";
            
            $params = [];
            if ($course_id !== 'all') {
                $query .= " WHERE q.courseid = ?";
                $params[] = $course_id;
            }
            
            $query .= " ORDER BY f.Id DESC LIMIT 50";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            sendJsonResponse(['status' => 'success', 'comments' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}

elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'assign_staff') {
        $course_id = trim($input['course_id'] ?? '');
        $course_name = trim($input['course_name'] ?? '');
        $dept_id = trim($input['dept_id'] ?? '');
        $semester = (int) ($input['semester'] ?? 1);
        $course_type = $input['course_type'] ?? 'UG';
        $year = (int) ($input['year'] ?? 1);
        $staff_id = trim($input['staff_id'] ?? '');
        $is_edit = (bool) ($input['is_edit'] ?? false);
        $old_course_id = trim($input['old_course_id'] ?? '');
        
        if (empty($course_id) || empty($course_name) || empty($dept_id) || empty($staff_id)) {
            sendJsonResponse(['status' => 'error', 'message' => 'All course details are required'], 400);
        }
        
        try {
            if ($is_edit) {
                // If course ID changed, update references
                if ($course_id !== $old_course_id) {
                    $pdo->beginTransaction();
                    
                    // We need to temporarily disable foreign keys to change the primary key
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
                    
                    $stmt = $pdo->prepare("UPDATE question SET courseid = ? WHERE courseid = ?");
                    $stmt->execute([$course_id, $old_course_id]);
                    
                    $stmt = $pdo->prepare("UPDATE course SET Courseid = ?, Coursename = ?, Deptid = ?, Semester = ?, Staffid = ?, course_type = ?, year = ? WHERE Courseid = ?");
                    $stmt->execute([$course_id, $course_name, $dept_id, $semester, $staff_id, $course_type, $year, $old_course_id]);
                    
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
                    $pdo->commit();
                } else {
                    $stmt = $pdo->prepare("UPDATE course SET Coursename = ?, Deptid = ?, Semester = ?, Staffid = ?, course_type = ?, year = ? WHERE Courseid = ?");
                    $stmt->execute([$course_name, $dept_id, $semester, $staff_id, $course_type, $year, $course_id]);
                }
                sendJsonResponse(['status' => 'success', 'message' => 'Course updated successfully']);
            } else {
                // Check if course already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM course WHERE Courseid = ?");
                $stmt->execute([$course_id]);
                if ($stmt->fetchColumn() > 0) {
                    sendJsonResponse(['status' => 'error', 'message' => 'Course ID already exists'], 400);
                }
                
                $stmt = $pdo->prepare("INSERT INTO course (Courseid, Coursename, Deptid, Semester, Staffid, course_type, year) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$course_id, $course_name, $dept_id, $semester, $staff_id, $course_type, $year]);
                sendJsonResponse(['status' => 'success', 'message' => 'Course created successfully']);
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'delete_course') {
        $course_id = $input['course_id'] ?? '';
        if (empty($course_id)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Course ID is required'], 400);
        }
        
        try {
            $pdo->beginTransaction();
            // Delete feedback linked to questions of this course
            $stmt = $pdo->prepare("DELETE FROM feedback WHERE Questionid IN (SELECT Id FROM question WHERE courseid = ?)");
            $stmt->execute([$course_id]);
            
            // Delete questions of this course
            $stmt = $pdo->prepare("DELETE FROM question WHERE courseid = ?");
            $stmt->execute([$course_id]);
            
            // Delete course
            $stmt = $pdo->prepare("DELETE FROM course WHERE Courseid = ?");
            $stmt->execute([$course_id]);
            
            $pdo->commit();
            sendJsonResponse(['status' => 'success', 'message' => 'Course and all related feedback deleted']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'create_login') {
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? '';
        $display_name = trim($input['display_name'] ?? '');
        $dept_id = trim($input['dept_id'] ?? NULL);
        $class = trim($input['class'] ?? NULL);
        $is_edit = (bool) ($input['is_edit'] ?? false);
        $old_username = trim($input['old_username'] ?? '');
        
        if (empty($username) || empty($password) || empty($role) || ($role !== 'admin' && empty($display_name))) {
            sendJsonResponse(['status' => 'error', 'message' => 'Required fields are missing'], 400);
        }
        
        try {
            $pdo->beginTransaction();
            
            if ($is_edit) {
                // If username changed, update foreign key tables
                if ($username !== $old_username) {
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
                    
                    // Update user credentials
                    $stmt = $pdo->prepare("UPDATE users SET Username = ?, Password = ?, Role = ? WHERE Username = ?");
                    $stmt->execute([$username, $password, $role, $old_username]);
                    
                    // Delete details from old tables
                    $pdo->prepare("DELETE FROM student WHERE studentid = ?")->execute([$old_username]);
                    $pdo->prepare("DELETE FROM staff WHERE Staffid = ?")->execute([$old_username]);
                    $pdo->prepare("DELETE FROM feedback WHERE studentid = ?")->execute([$old_username]);
                    
                    // Update courses where staff was assigned
                    $pdo->prepare("UPDATE course SET Staffid = ? WHERE Staffid = ?")->execute([$username, $old_username]);
                    
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
                } else {
                    // Update user credentials
                    $stmt = $pdo->prepare("UPDATE users SET Password = ?, Role = ? WHERE Username = ?");
                    $stmt->execute([$password, $role, $username]);
                    
                    // Clean old details to avoid role conflicts
                    $pdo->prepare("DELETE FROM student WHERE studentid = ?")->execute([$username]);
                    $pdo->prepare("DELETE FROM staff WHERE Staffid = ?")->execute([$username]);
                }
                
                // Reinsert details according to role
                if ($role === 'student') {
                    $stmt = $pdo->prepare("INSERT INTO student (studentid, studentname, class, Deptid) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $display_name, $class, $dept_id]);
                } elseif ($role === 'staff') {
                    $stmt = $pdo->prepare("INSERT INTO staff (Staffid, Staffname, Deptid) VALUES (?, ?, ?)");
                    $stmt->execute([$username, $display_name, $dept_id]);
                }
                
                $pdo->commit();
                sendJsonResponse(['status' => 'success', 'message' => 'User updated successfully']);
            } else {
                // Check if username already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE Username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetchColumn() > 0) {
                    sendJsonResponse(['status' => 'error', 'message' => 'Username already exists'], 400);
                }
                
                // Insert User
                $stmt = $pdo->prepare("INSERT INTO users (Username, Password, Role) VALUES (?, ?, ?)");
                $stmt->execute([$username, $password, $role]);
                
                // Insert corresponding student/staff details
                if ($role === 'student') {
                    $stmt = $pdo->prepare("INSERT INTO student (studentid, studentname, class, Deptid) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $display_name, $class, $dept_id]);
                } elseif ($role === 'staff') {
                    $stmt = $pdo->prepare("INSERT INTO staff (Staffid, Staffname, Deptid) VALUES (?, ?, ?)");
                    $stmt->execute([$username, $display_name, $dept_id]);
                }
                
                $pdo->commit();
                sendJsonResponse(['status' => 'success', 'message' => 'User account created successfully']);
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
    
    elseif ($action === 'delete_user') {
        $username = $input['username'] ?? '';
        if (empty($username)) {
            sendJsonResponse(['status' => 'error', 'message' => 'Username is required'], 400);
        }
        
        try {
            $pdo->beginTransaction();
            
            // Delete related feedbacks
            $stmt = $pdo->prepare("DELETE FROM feedback WHERE studentid = ?");
            $stmt->execute([$username]);
            
            // Clear staff assignment in courses
            $stmt = $pdo->prepare("UPDATE course SET Staffid = NULL WHERE Staffid = ?");
            $stmt->execute([$username]);
            
            // Delete details
            $stmt = $pdo->prepare("DELETE FROM student WHERE studentid = ?");
            $stmt->execute([$username]);
            
            $stmt = $pdo->prepare("DELETE FROM staff WHERE Staffid = ?");
            $stmt->execute([$username]);
            
            // Delete user login
            $stmt = $pdo->prepare("DELETE FROM users WHERE Username = ?");
            $stmt->execute([$username]);
            
            $pdo->commit();
            sendJsonResponse(['status' => 'success', 'message' => 'User and all related records deleted']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'reset_feedback') {
        try {
            // Truncate feedback entries
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
            $pdo->exec("TRUNCATE TABLE feedback;");
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
            
            sendJsonResponse(['status' => 'success', 'message' => 'All feedback entries have been reset successfully!']);
        } catch (PDOException $e) {
            sendJsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
?>
