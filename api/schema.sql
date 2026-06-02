-- Database schema for Course Feedback System

CREATE TABLE users (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(30) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    Role ENUM('student', 'staff', 'admin') NOT NULL
);

CREATE TABLE department (
    deptid VARCHAR(30) PRIMARY KEY,
    deptname VARCHAR(100) NOT NULL
);

CREATE TABLE staff (
    Staffid VARCHAR(30) PRIMARY KEY,
    Staffname VARCHAR(100) NOT NULL,
    Deptid VARCHAR(30),
    FOREIGN KEY (Deptid) REFERENCES department(deptid)
);

CREATE TABLE student (
    studentid VARCHAR(30) PRIMARY KEY,
    studentname VARCHAR(100) NOT NULL,
    class VARCHAR(50),
    Deptid VARCHAR(30),
    FOREIGN KEY (Deptid) REFERENCES department(deptid)
);

CREATE TABLE course (
    Courseid VARCHAR(30) PRIMARY KEY,
    Coursename VARCHAR(100) NOT NULL,
    Deptid VARCHAR(30),
    Semester INT,
    Staffid VARCHAR(30),
    course_type ENUM('UG', 'PG') NOT NULL DEFAULT 'UG',
    year INT NOT NULL DEFAULT 1,
    FOREIGN KEY (Deptid) REFERENCES department(deptid),
    FOREIGN KEY (Staffid) REFERENCES staff(Staffid)
);

CREATE TABLE question (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    courseid VARCHAR(30),
    Question_text TEXT NOT NULL,
    Role ENUM('student', 'staff', 'admin'),
    FOREIGN KEY (courseid) REFERENCES course(Courseid)
);

CREATE TABLE feedback (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    studentid VARCHAR(30),
    Questionid INT,
    Opton ENUM('Excellent', 'Very Good', 'Good', 'Not Bad') NOT NULL,
    FOREIGN KEY (studentid) REFERENCES student(studentid),
    FOREIGN KEY (Questionid) REFERENCES question(Id)
);
