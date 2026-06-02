<?php
session_start();
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin.php");
        exit;
    } elseif ($_SESSION['role'] === 'staff') {
        header("Location: staff.php");
        exit;
    } elseif ($_SESSION['role'] === 'student') {
        header("Location: student.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Feedback System | Login</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=3.0">
</head>
<body class="d-flex align-items-center justify-content-center">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="glass-panel p-5 text-center">
                    <div class="mb-4">
                        <i class="fa-solid fa-graduation-cap fa-3x glow-icon mb-3"></i>
                        <h2 class="text-gradient">Welcome Back</h2>
                        <p class="text-muted">Sign in to the Course Feedback System</p>
                    </div>

                    <form id="loginForm">
                        <div class="mb-3 text-start">
                            <label class="form-label text-muted small">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0" style="border-color: var(--glass-border); color: var(--text-muted);"><i class="fa-solid fa-user"></i></span>
                                <input type="text" id="username" class="form-control border-start-0" placeholder="Enter your username" required>
                            </div>
                        </div>

                        <div class="mb-4 text-start">
                            <label class="form-label text-muted small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0" style="border-color: var(--glass-border); color: var(--text-muted);"><i class="fa-solid fa-lock"></i></span>
                                <input type="password" id="password" class="form-control border-start-0" placeholder="Enter your password" required>
                            </div>
                        </div>

                        <div class="mb-4 text-start d-none">
                            <label class="form-label text-muted small">Role</label>
                            <select id="role" class="form-select">
                                <option value="" disabled>Select your role...</option>
                                <option value="student" selected>Student</option>
                                <option value="staff">Staff</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-neon w-100 py-2">
                            Access Dashboard <i class="fa-solid fa-arrow-right ms-2"></i>
                        </button>
                    </form>
                    
                    <div class="mt-4 pt-3 border-top" style="border-color: var(--glass-border) !important;">
                        <p class="small text-muted mb-0">Powered by Next-Gen Analytics</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom Logic -->
    <script src="assets/js/main.js"></script>
</body>
</html>
