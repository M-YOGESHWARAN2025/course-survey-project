<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | CFS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=3.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-glass sticky-top py-3">
        <div class="container">
            <a class="navbar-brand text-gradient" href="#"><i class="fa-solid fa-chart-pie me-2"></i>CFS Staff Portal</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item me-3">
                        <span class="text-muted"><i class="fa-regular fa-user me-1"></i> <span id="userDisplay"><?php echo htmlspecialchars($_SESSION['display_name']); ?></span></span>
                    </li>
                    <li class="nav-item">
                        <button id="logoutBtn" class="btn btn-neon-outline btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <!-- Landing view: Course List -->
        <div id="courseListContainer">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="text-gradient">My Assigned Courses</h2>
                    <p class="text-muted">Select a course to view analytics, manage feedback questions, or track student submissions.</p>
                </div>
            </div>
            <div class="row" id="courseListGrid">
                <!-- Courses dynamically loaded here -->
            </div>
        </div>

        <!-- Course Dashboard: visible when a course is selected -->
        <div id="courseDashboardContainer" style="display: none;">
            <div class="row mb-4 align-items-center">
                <div class="col-12 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <button id="backToCoursesBtn" class="btn btn-neon-outline btn-sm me-3"><i class="fa-solid fa-arrow-left me-1"></i> Back to Courses</button>
                        <div>
                            <h2 id="courseDashboardTitle" class="text-gradient mb-0">Course Dashboard</h2>
                            <p id="courseDashboardSub" class="text-muted mb-0"></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation for selected course -->
            <ul class="nav nav-pills mb-4 glass-panel p-2" id="courseDashboardTabs" role="tablist" style="border-radius: 12px;">
                <li class="nav-item" role="presentation" style="flex: 1; text-align: center;">
                    <button class="nav-link active w-100 py-2 fw-semibold" id="analytics-tab" data-bs-toggle="pill" data-bs-target="#analytics-panel" type="button" role="tab" style="border-radius: 8px;">
                        <i class="fa-solid fa-chart-simple me-2"></i>Feedback Analytics
                    </button>
                </li>
                <li class="nav-item" role="presentation" style="flex: 1; text-align: center;">
                    <button class="nav-link w-100 py-2 fw-semibold" id="questions-tab" data-bs-toggle="pill" data-bs-target="#questions-panel" type="button" role="tab" style="border-radius: 8px;">
                        <i class="fa-solid fa-clipboard-question me-2"></i>Feedback Questions
                    </button>
                </li>
                <li class="nav-item" role="presentation" style="flex: 1; text-align: center;">
                    <button class="nav-link w-100 py-2 fw-semibold" id="submissions-tab" data-bs-toggle="pill" data-bs-target="#submissions-panel" type="button" role="tab" style="border-radius: 8px;">
                        <i class="fa-solid fa-users me-2"></i>Student Submissions
                    </button>
                </li>
            </ul>

            <!-- Tab Panels -->
            <div class="tab-content" id="courseDashboardTabContent">
                <!-- Panel 1: Analytics -->
                <div class="tab-pane fade show active" id="analytics-panel" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8 mb-4">
                            <div class="glass-panel p-4 h-100">
                                <h5 class="mb-4">Average Feedback Ratings</h5>
                                <div style="position: relative; height: 350px;">
                                    <canvas id="mainChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 mb-4">
                            <div class="glass-panel p-4 h-100">
                                <h5 class="mb-4">Recent Feedback Submissions</h5>
                                <div id="commentsList" style="max-height: 350px; overflow-y: auto;" class="pe-2">
                                    <!-- Dynamic -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel 2: Questions -->
                <div class="tab-pane fade" id="questions-panel" role="tabpanel">
                    <div class="row">
                        <div class="col-12">
                            <div class="glass-panel p-4">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h5 class="mb-0">Manage Course Feedback Questions</h5>
                                    <button class="btn btn-neon btn-sm" onclick="prepareQuestionModal('add')">
                                        <i class="fa-solid fa-plus me-1"></i> Add Question
                                    </button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-glass">
                                        <thead>
                                            <tr>
                                                <th style="width: 100px;">Q ID</th>
                                                <th>Question Text</th>
                                                <th style="width: 150px;" class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="questionsTableBody">
                                            <!-- Dynamic -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel 3: Submission Status -->
                <div class="tab-pane fade" id="submissions-panel" role="tabpanel">
                    <div class="row">
                        <div class="col-12">
                            <div class="glass-panel p-4">
                                <h5 class="mb-4">Student Feedback Submission Status</h5>
                                <div class="table-responsive">
                                    <table class="table table-glass">
                                        <thead>
                                            <tr>
                                                <th>Register Number (Username)</th>
                                                <th>Student Name</th>
                                                <th>Class</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody id="submissionsTableBody">
                                            <!-- Dynamic -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Question Modal -->
    <div class="modal fade" id="questionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-panel" style="background: var(--bg-dark);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title text-gradient" id="qModalTitle">Add Question</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="questionForm">
                        <input type="hidden" id="qId">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Course ID</label>
                            <input type="text" class="form-control" id="qCourseId" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small">Question Text</label>
                            <input type="text" class="form-control" id="qText" required placeholder="Enter feedback statement...">
                        </div>
                        <button type="submit" class="btn btn-neon w-100">Save Question</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/charts.js"></script>
</body>
</html>
