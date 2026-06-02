<?php
// api/db_seed.php
require_once 'db.php';

try {
    // 1. Clear existing data in reverse order of foreign keys
    echo "Clearing existing data...<br>";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE feedback;");
    $pdo->exec("TRUNCATE TABLE question;");
    $pdo->exec("TRUNCATE TABLE course;");
    $pdo->exec("TRUNCATE TABLE student;");
    $pdo->exec("TRUNCATE TABLE staff;");
    $pdo->exec("TRUNCATE TABLE department;");
    $pdo->exec("TRUNCATE TABLE users;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Existing tables cleared.<br>";

    // 2. Insert Departments
    echo "Seeding departments...<br>";
    $stmt = $pdo->prepare("INSERT INTO department (deptid, deptname) VALUES (?, ?)");
    $stmt->execute(['CS', 'Computer Science']);
    $stmt->execute(['IT', 'Information Technology']);

    // 3. Insert Staff
    echo "Seeding staff...<br>";
    $stmt = $pdo->prepare("INSERT INTO staff (Staffid, Staffname, Deptid) VALUES (?, ?, ?)");
    $stmt->execute(['staff1', 'Mrs. S. Gowsalya', 'CS']);
    $stmt->execute(['staff2', 'Mrs. L. Priya', 'CS']);

    // 4. Insert Students
    echo "Seeding students...<br>";
    $stmt = $pdo->prepare("INSERT INTO student (studentid, studentname, class, Deptid) VALUES (?, ?, ?, ?)");
    $stmt->execute(['A12UCS088', 'S. Yuvaraj', 'III B.Sc. CS', 'CS']);
    $stmt->execute(['A12UCS087', 'M. Yogeshwaran', 'III B.Sc. CS', 'CS']);
    $stmt->execute(['student1', 'John Doe', 'III B.Sc. CS', 'CS']);

    // 5. Insert Users (Plain text passwords to match strcmp code in PDF project)
    echo "Seeding users...<br>";
    $stmt = $pdo->prepare("INSERT INTO users (Username, Password, Role) VALUES (?, ?, ?)");
    $stmt->execute(['admin', 'admin123', 'admin']);
    $stmt->execute(['staff1', 'staff123', 'staff']);
    $stmt->execute(['staff2', 'staff123', 'staff']);
    $stmt->execute(['A12UCS088', 'student123', 'student']);
    $stmt->execute(['A12UCS087', 'student123', 'student']);
    $stmt->execute(['student1', 'student123', 'student']);

    // 6. Insert Courses
    echo "Seeding courses...<br>";
    $stmt = $pdo->prepare("INSERT INTO course (Courseid, Coursename, Deptid, Semester, Staffid, course_type, year) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['CS101', 'Introduction to Computer Science', 'CS', 5, 'staff1', 'UG', 3]);
    $stmt->execute(['CS202', 'Data Structures and Algorithms', 'CS', 5, 'staff2', 'UG', 3]);
    $stmt->execute(['CS303', 'Web Technologies', 'CS', 5, 'staff1', 'UG', 3]);

    // 7. Insert Baseline Questions (with role 'student' as default)
    echo "Seeding questions...<br>";
    $stmt = $pdo->prepare("INSERT INTO question (courseid, Question_text, Role) VALUES (?, ?, ?)");
    
    // CS101 Questions
    $stmt->execute(['CS101', 'How would you rate the teaching quality?', 'student']);
    $stmt->execute(['CS101', 'Was the course content relevant and up-to-date?', 'student']);
    $stmt->execute(['CS101', 'How clear were the explanations of complex topics?', 'student']);
    $stmt->execute(['CS101', 'Any additional comments for improvement?', 'student']);

    // CS202 Questions
    $stmt->execute(['CS202', 'How would you rate the teaching quality?', 'student']);
    $stmt->execute(['CS202', 'Was the course content relevant and up-to-date?', 'student']);
    $stmt->execute(['CS202', 'How clear were the explanations of complex topics?', 'student']);
    $stmt->execute(['CS202', 'Any additional comments for improvement?', 'student']);

    // CS303 Questions
    $stmt->execute(['CS303', 'How would you rate the teaching quality?', 'student']);
    $stmt->execute(['CS303', 'Was the course content relevant and up-to-date?', 'student']);
    $stmt->execute(['CS303', 'How clear were the explanations of complex topics?', 'student']);
    $stmt->execute(['CS303', 'Any additional comments for improvement?', 'student']);

    echo "Database seeding complete!<br>";
} catch (PDOException $e) {
    echo "Database seeding failed: " . $e->getMessage() . "<br>";
}
?>
