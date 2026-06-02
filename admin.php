<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CFS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=3.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- PDF Generation Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        .nav-pills .nav-link {
            color: var(--text-muted);
            border: 1px solid transparent;
            transition: all 0.3s ease;
        }
        .nav-pills .nav-link.active, .nav-pills .show > .nav-link {
            color: #fff;
            background: linear-gradient(135deg, var(--neon-purple) 0%, var(--neon-blue) 100%);
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
        }
        .nav-pills .nav-link:hover:not(.active) {
            color: var(--neon-blue);
            border-color: rgba(0, 242, 254, 0.2);
            background: rgba(255, 255, 255, 0.02);
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-glass sticky-top py-3">
        <div class="container">
            <a class="navbar-brand text-gradient" href="#"><i class="fa-solid fa-shield-halved me-2"></i>CFS Admin Portal</a>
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
        <div class="row mb-4 align-items-center">
            <div class="col-md-6">
                <h2 class="text-gradient">System Administration</h2>
                <p class="text-muted">Manage system data, configure user logs, and export feedback summaries.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <button id="resetFeedbackBtn" class="btn btn-outline-danger btn-sm border-2 fw-semibold px-3 py-2" style="border-radius: 8px;">
                    <i class="fa-solid fa-trash-can me-1"></i> Reset System Feedback
                </button>
            </div>
        </div>

        <div class="row mb-4">
            <!-- Stats -->
            <div class="col-md-4 mb-4">
                <div class="glass-panel p-4 text-center h-100">
                    <i class="fa-solid fa-users fa-2x text-neon-blue mb-3"></i>
                    <h3 id="statStudents" class="mb-1">0</h3>
                    <p class="text-muted mb-0">Total Students</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="glass-panel p-4 text-center h-100">
                    <i class="fa-solid fa-book fa-2x text-neon-purple mb-3"></i>
                    <h3 id="statCourses" class="mb-1">0</h3>
                    <p class="text-muted mb-0">Active Courses</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="glass-panel p-4 text-center h-100">
                    <i class="fa-solid fa-comment-dots fa-2x text-success mb-3"></i>
                    <h3 id="statFeedback" class="mb-1">0</h3>
                    <p class="text-muted mb-0">Feedbacks Submitted</p>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <ul class="nav nav-pills mb-4 glass-panel p-2" id="adminTabs" role="tablist" style="border-radius: 12px;">
            <li class="nav-item" role="presentation" style="flex: 1; text-align: center;">
                <button class="nav-link active w-100 py-2.5 fw-semibold" id="feedback-results-tab" data-bs-toggle="pill" data-bs-target="#feedback-results-panel" type="button" role="tab">
                    <i class="fa-solid fa-square-poll-vertical me-2"></i>Feedback Results
                </button>
            </li>
            <li class="nav-item" role="presentation" style="flex: 1; text-align: center;">
                <button class="nav-link w-100 py-2.5 fw-semibold" id="submissions-tab" data-bs-toggle="pill" data-bs-target="#submissions-panel" type="button" role="tab">
                    <i class="fa-solid fa-chart-line me-2"></i>Submission Tracking
                </button>
            </li>
            <li class="nav-item" role="presentation" style="flex: 1; text-align: center;">
                <button class="nav-link w-100 py-2.5 fw-semibold" id="courses-tab" data-bs-toggle="pill" data-bs-target="#courses-panel" type="button" role="tab">
                    <i class="fa-solid fa-list-check me-2"></i>Course Assignment
                </button>
            </li>
            <li class="nav-item" role="presentation" style="flex: 1; text-align: center;">
                <button class="nav-link w-100 py-2.5 fw-semibold" id="users-tab" data-bs-toggle="pill" data-bs-target="#users-panel" type="button" role="tab">
                    <i class="fa-solid fa-users-gear me-2"></i>User Accounts
                </button>
            </li>
        </ul>

        <!-- Tab Content Panels -->
        <div class="tab-content mb-5" id="adminTabContent">
            
            <!-- Panel 1: Feedback Results (Analytics & PDF Export) -->
            <div class="tab-pane fade show active" id="feedback-results-panel" role="tabpanel">
                <div class="glass-panel p-4 mb-4">
                    <div class="row align-items-center mb-4">
                        <div class="col-md-3 mb-2">
                            <label class="form-label text-muted small">Department</label>
                            <select id="resDeptFilter" class="form-select">
                                <option value="all">All Departments</option>
                                <!-- Dynamic -->
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label text-muted small">Course</label>
                            <select id="resCourseFilter" class="form-select">
                                <option value="all">All Courses</option>
                                <!-- Dynamic -->
                            </select>
                        </div>
                        <div class="col-md-6 mb-2 text-md-end align-self-end">
                            <button id="exportPdfBtn" class="btn btn-neon-outline me-2"><i class="fa-solid fa-file-pdf me-1"></i> Export to PDF</button>
                            <button id="loadAnalyticsBtn" class="btn btn-neon"><i class="fa-solid fa-arrows-rotate me-1"></i> Load Data</button>
                        </div>
                    </div>

                    <!-- PDF Report Wrapper -->
                    <div id="analyticsReportContainer" class="p-3" style="background: transparent; border-radius: 12px;">
                        <div class="pdf-header d-none text-center mb-4">
                            <h2 class="text-neon-blue">Course Feedback System</h2>
                            <h4 class="text-light">Overall Rating Analytics Report</h4>
                            <hr style="border-color: rgba(255,255,255,0.2)">
                        </div>
                        <div class="row">
                            <div class="col-lg-8 mb-4">
                                <div class="glass-panel p-4 h-100" style="background: rgba(20, 25, 45, 0.75);">
                                    <h5 class="mb-4">Average Feedback Scores</h5>
                                    <div style="position: relative; height: 350px;">
                                        <canvas id="adminChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 mb-4">
                                <div class="glass-panel p-4 h-100" style="background: rgba(20, 25, 45, 0.75);">
                                    <h5 class="mb-4">Responses Feed</h5>
                                    <div id="adminCommentsList" style="max-height: 350px; overflow-y: auto;" class="pe-2">
                                        <!-- Dynamic -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel 2: Submission Tracking -->
            <div class="tab-pane fade" id="submissions-panel" role="tabpanel">
                <div class="glass-panel p-4">
                    <h4 class="mb-4">Student Submission Status Tracking</h4>
                    <div class="table-responsive">
                        <table class="table table-glass">
                            <thead>
                                <tr>
                                    <th>Username (Reg No)</th>
                                    <th>Student Name</th>
                                    <th>Class</th>
                                    <th>Completed Feedback</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="trackingTableBody">
                                <!-- Dynamic -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Panel 3: Course Assignment -->
            <div class="tab-pane fade" id="courses-panel" role="tabpanel">
                <div class="glass-panel p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="mb-0">Course Management & Staff Assignment</h4>
                        <button class="btn btn-neon btn-sm" onclick="openCourseModal('add')">
                            <i class="fa-solid fa-plus me-1"></i> Add Course
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-glass">
                            <thead>
                                <tr>
                                    <th>Course ID</th>
                                    <th>Course Name</th>
                                    <th>Department</th>
                                    <th>Year/Sem</th>
                                    <th>Level</th>
                                    <th>Assigned Instructor</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="coursesTableBody">
                                <!-- Dynamic -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Panel 4: User Accounts -->
            <div class="tab-pane fade" id="users-panel" role="tabpanel">
                <div class="glass-panel p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="mb-0">User Account Logins</h4>
                        <button class="btn btn-neon btn-sm" onclick="openUserModal('add')">
                            <i class="fa-solid fa-plus me-1"></i> Add User Account
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-glass">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Password</th>
                                    <th>Role</th>
                                    <th>Display Name</th>
                                    <th>Dept</th>
                                    <th>Class/Year</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="usersTableBody">
                                <!-- Dynamic -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Course Modal -->
    <div class="modal fade" id="courseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-panel" style="background: var(--bg-dark);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title text-gradient" id="courseModalTitle">Add Course</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="courseForm">
                        <input type="hidden" id="courseIsEdit">
                        <input type="hidden" id="courseOldId">
                        
                        <div class="mb-3">
                            <label class="form-label text-muted small">Course ID</label>
                            <input type="text" class="form-control" id="cId" required placeholder="e.g. CS101">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small">Course Name</label>
                            <input type="text" class="form-control" id="cName" required placeholder="e.g. Data Structures">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small">Department</label>
                            <select class="form-select" id="cDeptId" required>
                                <!-- Dynamic -->
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small">Course Level</label>
                                <select class="form-select" id="cType" required>
                                    <option value="UG">Undergraduate (UG)</option>
                                    <option value="PG">Postgraduate (PG)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small">Year</label>
                                <select class="form-select" id="cYear" required>
                                    <option value="1">Year 1</option>
                                    <option value="2">Year 2</option>
                                    <option value="3" id="cYear3Option">Year 3</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small">Semester</label>
                                <input type="number" class="form-control" id="cSemester" min="1" max="6" required value="1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small">Assigned Staff</label>
                                <select class="form-select" id="cStaffId" required>
                                    <!-- Dynamic -->
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-neon w-100">Save Course</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- User Account Modal -->
    <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-panel" style="background: var(--bg-dark);">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title text-gradient" id="userModalTitle">Add User Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="userForm">
                        <input type="hidden" id="userIsEdit">
                        <input type="hidden" id="userOldUsername">
                        
                        <div class="mb-3">
                            <label class="form-label text-muted small">Username (Register No / ID)</label>
                            <input type="text" class="form-control" id="uUsername" required placeholder="e.g. A12UCS088">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small">Password</label>
                            <input type="text" class="form-control" id="uPassword" required placeholder="Enter password...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small">Role</label>
                            <select class="form-select" id="uRole" required>
                                <option value="student">Student</option>
                                <option value="staff">Staff</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        
                        <!-- Extra fields for non-admin accounts -->
                        <div id="uDetailFields">
                            <div class="mb-3">
                                <label class="form-label text-muted small">Full Name</label>
                                <input type="text" class="form-control" id="uDisplayName" placeholder="e.g. John Doe">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small">Department</label>
                                <select class="form-select" id="uDeptId">
                                    <!-- Dynamic -->
                                </select>
                            </div>
                            <div class="mb-3" id="uClassField">
                                <label class="form-label text-muted small">Class (e.g. III B.Sc. CS)</label>
                                <input type="text" class="form-control" id="uClass" placeholder="e.g. III B.Sc. CS">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-neon w-100">Save Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <script>
        let adminChartInstance = null;
        let globalDepartments = [];
        let globalCourses = [];
        let globalStaff = [];
        let lastAnalyticsData = [];
        let lastCommentsData = [];
        let currentLoadedCourseId = 'all';
        let currentLoadedDeptId = 'all';

        document.addEventListener('DOMContentLoaded', () => {
            // Dropdowns populating & initial loading
            initAdminPortal();
            
            // Tab switch listeners to refresh respective views
            document.getElementById('feedback-results-tab').addEventListener('click', () => refreshFeedbackResultsView());
            document.getElementById('submissions-tab').addEventListener('click', () => loadSubmissionTracking());
            document.getElementById('courses-tab').addEventListener('click', () => loadCoursesList());
            document.getElementById('users-tab').addEventListener('click', () => loadUsersList());

            // Course Level toggle (PG year limits to 2 years)
            document.getElementById('cType').addEventListener('change', (e) => {
                const year3Opt = document.getElementById('cYear3Option');
                if (e.target.value === 'PG') {
                    year3Opt.disabled = true;
                    if (document.getElementById('cYear').value === '3') {
                        document.getElementById('cYear').value = '2';
                    }
                } else {
                    year3Opt.disabled = false;
                }
            });

            // User Role toggle (hide/show details fields)
            document.getElementById('uRole').addEventListener('change', (e) => {
                toggleUserDetailFields(e.target.value);
            });

            // Reset Feedback Button
            document.getElementById('resetFeedbackBtn').addEventListener('click', handleResetFeedback);

            // Filter button
            document.getElementById('loadAnalyticsBtn').addEventListener('click', () => {
                const courseId = document.getElementById('resCourseFilter').value;
                loadAnalyticsReport(courseId);
            });

            // Department filter changes course filter dropdown
            document.getElementById('resDeptFilter').addEventListener('change', (e) => {
                populateCourseFilterDropdown(e.target.value);
            });

            // Export PDF Button
            document.getElementById('exportPdfBtn').addEventListener('click', exportAnalyticsToPdf);

            // Forms Submit listeners
            document.getElementById('courseForm').addEventListener('submit', handleCourseSubmit);
            document.getElementById('userForm').addEventListener('submit', handleUserSubmit);
        });

        // Initialize portal data
        const initAdminPortal = async () => {
            await loadStats();
            await fetchDropdownMetadata();
            populateFilterDropdowns();
            refreshFeedbackResultsView();
        };

        const loadStats = async () => {
            try {
                const res = await fetch('api/api_admin.php?action=stats');
                const data = await res.json();
                if (data.status === 'success') {
                    document.getElementById('statStudents').innerText = data.stats.students;
                    document.getElementById('statCourses').innerText = data.stats.courses;
                    document.getElementById('statFeedback').innerText = data.stats.feedbacks;
                }
            } catch (err) {
                console.error('Error fetching stats:', err);
            }
        };

        const fetchDropdownMetadata = async () => {
            try {
                // Fetch Departments
                let res = await fetch('api/api_admin.php?action=departments_list');
                let data = await res.json();
                if (data.status === 'success') globalDepartments = data.departments;

                // Fetch Staff
                res = await fetch('api/api_admin.php?action=staff_list');
                data = await res.json();
                if (data.status === 'success') globalStaff = data.staff;

                // Fetch Courses
                res = await fetch('api/api_admin.php?action=courses_list');
                data = await res.json();
                if (data.status === 'success') globalCourses = data.courses;

            } catch (err) {
                console.error('Error fetching metadata:', err);
            }
        };

        const populateFilterDropdowns = () => {
            // Populate Department filters
            const deptFilter = document.getElementById('resDeptFilter');
            const cDeptId = document.getElementById('cDeptId');
            const uDeptId = document.getElementById('uDeptId');

            deptFilter.innerHTML = '<option value="all">All Departments</option>';
            cDeptId.innerHTML = '<option value="" selected disabled>Select Department...</option>';
            uDeptId.innerHTML = '<option value="" selected disabled>Select Department...</option>';

            globalDepartments.forEach(d => {
                deptFilter.innerHTML += `<option value="${d.id}">${d.name}</option>`;
                cDeptId.innerHTML += `<option value="${d.id}">${d.name}</option>`;
                uDeptId.innerHTML += `<option value="${d.id}">${d.name}</option>`;
            });

            // Populate Staff dropdown
            const cStaffId = document.getElementById('cStaffId');
            cStaffId.innerHTML = '<option value="" selected disabled>Select Instructor...</option>';
            globalStaff.forEach(s => {
                cStaffId.innerHTML += `<option value="${s.id}">${s.name} (${s.dept_id})</option>`;
            });

            // Populate Course filters
            populateCourseFilterDropdown('all');
        };

        const populateCourseFilterDropdown = (deptId) => {
            const courseFilter = document.getElementById('resCourseFilter');
            courseFilter.innerHTML = '<option value="all">All Courses</option>';
            
            const filtered = deptId === 'all' 
                ? globalCourses 
                : globalCourses.filter(c => c.dept_id === deptId);

            filtered.forEach(c => {
                courseFilter.innerHTML += `<option value="${c.id}">${c.id} - ${c.name}</option>`;
            });
        };

        // Tab views refresh functions
        const refreshFeedbackResultsView = () => {
            const courseId = document.getElementById('resCourseFilter').value;
            loadAnalyticsReport(courseId);
        };

        const loadAnalyticsReport = async (courseId) => {
            const commentsContainer = document.getElementById('adminCommentsList');
            commentsContainer.innerHTML = '<div class="text-center my-3"><div class="spinner-border text-info spinner-border-sm" role="status"></div></div>';
            
            try {
                // Fetch Analytics chart
                let res = await fetch(`api/api_admin.php?action=all_analytics&course_id=${courseId}`);
                let result = await res.json();
                
                if (result.status === 'success') {
                    const data = result.data;
                    lastAnalyticsData = data;
                    currentLoadedCourseId = courseId;
                    currentLoadedDeptId = document.getElementById('resDeptFilter').value;
                    const labels = data.map((q, idx) => `Q${idx + 1}`);
                    const dataPoints = data.map(q => q.average_rating);
                    
                    const canvas = document.getElementById('adminChart');
                    const ctx = canvas.getContext('2d');
                    
                    if (adminChartInstance) adminChartInstance.destroy();
                    
                    Chart.defaults.color = '#94a3b8';
                    Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';
                    
                    adminChartInstance = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Average Score',
                                data: dataPoints,
                                backgroundColor: 'rgba(79, 172, 254, 0.6)',
                                borderColor: 'rgba(0, 242, 254, 1)',
                                borderWidth: 1,
                                borderRadius: 6,
                                hoverBackgroundColor: 'rgba(79, 172, 254, 0.8)'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 5,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            },
                            plugins: {
                                tooltip: {
                                    callbacks: {
                                        title: (tooltipItems) => {
                                            const index = tooltipItems[0].dataIndex;
                                            return `${data[index].courseid}: ${data[index].question_text}`;
                                        }
                                    }
                                }
                            }
                        }
                    });
                }

                // Fetch Comments
                res = await fetch(`api/api_admin.php?action=all_comments&course_id=${courseId}`);
                result = await res.json();
                
                commentsContainer.innerHTML = '';
                if (result.status === 'success') {
                    const comments = result.comments;
                    lastCommentsData = comments || [];
                    if (comments.length === 0) {
                        commentsContainer.innerHTML = '<p class="text-muted small text-center my-5">No feedback comments submitted yet.</p>';
                        return;
                    }
                    
                    comments.forEach(c => {
                        commentsContainer.innerHTML += `
                            <div class="mb-3 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-neon-blue fw-bold">${c.courseid}</small>
                                    <span class="badge-glass-success py-1 px-2.5 small fw-bold">${c.response_value}</span>
                                </div>
                                <p class="mb-0 small text-light fw-medium">${c.Question_text}</p>
                                <small class="text-muted">Student: ${c.studentid}</small>
                            </div>
                        `;
                    });
                }
            } catch (err) {
                console.error(err);
                commentsContainer.innerHTML = '<p class="text-danger small">Error loading analytics.</p>';
            }
        };

        const loadSubmissionTracking = async () => {
            const tbody = document.getElementById('trackingTableBody');
            tbody.innerHTML = '<tr><td colspan="5" class="text-center"><div class="spinner-border text-info spinner-border-sm" role="status"></div></td></tr>';
            
            try {
                const res = await fetch('api/api_admin.php?action=tracking');
                const data = await res.json();
                
                if (data.status === 'success') {
                    tbody.innerHTML = '';
                    data.users.forEach(u => {
                        const total = parseInt(u.total_courses);
                        const submitted = parseInt(u.submitted_count);
                        let badge = '';
                        
                        if (submitted === 0) {
                            badge = '<span class="badge-glass-warning">Not Started</span>';
                        } else if (submitted < total) {
                            badge = '<span class="badge-glass-info">In Progress</span>';
                        } else {
                            badge = '<span class="badge-glass-success">Completed</span>';
                        }
                        
                        tbody.innerHTML += `
                            <tr>
                                <td class="fw-bold text-light">${u.username}</td>
                                <td>${u.display_name}</td>
                                <td class="text-muted">${u.class}</td>
                                <td>${submitted} / ${total} courses</td>
                                <td>${badge}</td>
                            </tr>
                        `;
                    });
                }
            } catch (err) {
                console.error(err);
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Failed to load tracking data.</td></tr>';
            }
        };

        const loadCoursesList = async () => {
            const tbody = document.getElementById('coursesTableBody');
            tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border text-info spinner-border-sm" role="status"></div></td></tr>';
            
            try {
                const res = await fetch('api/api_admin.php?action=courses_list');
                const data = await res.json();
                
                if (data.status === 'success') {
                    globalCourses = data.courses; // Cache update
                    tbody.innerHTML = '';
                    
                    if (globalCourses.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No courses registered. Click Add Course above!</td></tr>';
                        return;
                    }
                    
                    globalCourses.forEach(c => {
                        const escapedName = c.name.replace(/'/g, "\\'");
                        tbody.innerHTML += `
                            <tr>
                                <td class="fw-bold text-neon-blue">${c.id}</td>
                                <td class="text-light">${c.name}</td>
                                <td>${c.dept_name}</td>
                                <td>Year ${c.year} (Sem ${c.semester})</td>
                                <td><span class="badge-glass-info">${c.course_type}</span></td>
                                <td>${c.staff_name || '<em class="text-danger">Unassigned</em>'}</td>
                                <td class="text-end">
                                    <button class="btn-action-edit me-1" onclick="openCourseModal('edit', '${c.id}', '${escapedName}', '${c.dept_id}', ${c.semester}, '${c.course_type}', ${c.year}, '${c.staff_id}')" title="Edit Course"><i class="fa-solid fa-pen fa-xs"></i> Edit</button>
                                    <button class="btn-action-delete" onclick="deleteCourse('${c.id}')" title="Delete Course"><i class="fa-solid fa-trash fa-xs"></i> Delete</button>
                                </td>
                            </tr>
                        `;
                    });
                }
            } catch (err) {
                console.error(err);
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Failed to load courses list.</td></tr>';
            }
        };

        const loadUsersList = async () => {
            const tbody = document.getElementById('usersTableBody');
            tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border text-info spinner-border-sm" role="status"></div></td></tr>';
            
            try {
                const res = await fetch('api/api_admin.php?action=users_list');
                const data = await res.json();
                
                if (data.status === 'success') {
                    tbody.innerHTML = '';
                    const users = data.users;
                    
                    if (users.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No users registered.</td></tr>';
                        return;
                    }
                    
                    users.forEach(u => {
                        const escapedDisplay = (u.display_name || '').replace(/'/g, "\\'");
                        const roleClass = u.role === 'admin' ? 'badge-glass-danger' : u.role === 'staff' ? 'badge-glass-info' : 'badge-glass-success';
                        tbody.innerHTML += `
                            <tr>
                                <td class="fw-bold text-light">${u.username}</td>
                                <td class="text-muted text-monospace">${u.password}</td>
                                <td>
                                    <span class="${roleClass}">${u.role.toUpperCase()}</span>
                                </td>
                                <td>${u.display_name}</td>
                                <td>${u.dept_id || '-'}</td>
                                <td>${u.class || '-'}</td>
                                <td class="text-end">
                                    <button class="btn-action-edit me-1" onclick="openUserModal('edit', '${u.username}', '${u.password}', '${u.role}', '${escapedDisplay}', '${u.dept_id}', '${u.class}')" title="Edit User"><i class="fa-solid fa-pen fa-xs"></i> Edit</button>
                                    <button class="btn-action-delete" onclick="deleteUser('${u.username}')" title="Delete User"><i class="fa-solid fa-trash fa-xs"></i> Delete</button>
                                </td>
                            </tr>
                        `;
                    });
                }
            } catch (err) {
                console.error(err);
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Failed to load users list.</td></tr>';
            }
        };

        // Course Modals
        window.openCourseModal = (action, id = '', name = '', dept = '', sem = 1, type = 'UG', year = 1, staff = '') => {
            document.getElementById('courseForm').reset();
            document.getElementById('courseModalTitle').innerText = action === 'add' ? 'Add New Course' : 'Edit Course';
            document.getElementById('courseIsEdit').value = action === 'edit' ? '1' : '0';
            document.getElementById('courseOldId').value = id;
            document.getElementById('cId').disabled = action === 'edit';

            if (action === 'edit') {
                document.getElementById('cId').value = id;
                document.getElementById('cName').value = name;
                document.getElementById('cDeptId').value = dept;
                document.getElementById('cType').value = type;
                
                // Trigger PG constraint check
                const year3Opt = document.getElementById('cYear3Option');
                year3Opt.disabled = type === 'PG';
                
                document.getElementById('cYear').value = year;
                document.getElementById('cSemester').value = sem;
                document.getElementById('cStaffId').value = staff;
            }
            
            const modal = new bootstrap.Modal(document.getElementById('courseModal'));
            modal.show();
        };

        const handleCourseSubmit = async (e) => {
            e.preventDefault();
            const id = document.getElementById('cId').value.trim();
            const name = document.getElementById('cName').value.trim();
            const dept = document.getElementById('cDeptId').value;
            const sem = document.getElementById('cSemester').value;
            const type = document.getElementById('cType').value;
            const year = document.getElementById('cYear').value;
            const staff = document.getElementById('cStaffId').value;
            const isEdit = document.getElementById('courseIsEdit').value === '1';
            const oldId = document.getElementById('courseOldId').value;

            try {
                const res = await fetch('api/api_admin.php?action=assign_staff', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        course_id: id,
                        course_name: name,
                        dept_id: dept,
                        semester: sem,
                        course_type: type,
                        year: year,
                        staff_id: staff,
                        is_edit: isEdit,
                        old_course_id: oldId
                    })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    bootstrap.Modal.getInstance(document.getElementById('courseModal')).hide();
                    await fetchDropdownMetadata();
                    populateCourseFilterDropdown(document.getElementById('resDeptFilter').value);
                    loadCoursesList();
                    loadStats();
                } else {
                    alert('Error saving course: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('An error occurred while saving.');
            }
        };

        window.deleteCourse = async (id) => {
            if (confirm(`Are you sure you want to delete course ${id}? This will permanently remove all associated feedback ratings and questions!`)) {
                try {
                    const res = await fetch('api/api_admin.php?action=delete_course', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ course_id: id })
                    });
                    const data = await res.json();
                    if (data.status === 'success') {
                        await fetchDropdownMetadata();
                        populateCourseFilterDropdown(document.getElementById('resDeptFilter').value);
                        loadCoursesList();
                        loadStats();
                    } else {
                        alert('Delete failed: ' + data.message);
                    }
                } catch (err) {
                    console.error(err);
                    alert('An error occurred.');
                }
            }
        };

        // User Modals
        window.openUserModal = (action, username = '', password = '', role = 'student', display = '', dept = '', uClass = '') => {
            document.getElementById('userForm').reset();
            document.getElementById('userModalTitle').innerText = action === 'add' ? 'Add User Account' : 'Edit User Account';
            document.getElementById('userIsEdit').value = action === 'edit' ? '1' : '0';
            document.getElementById('userOldUsername').value = username;
            document.getElementById('uUsername').disabled = action === 'edit';

            if (action === 'edit') {
                document.getElementById('uUsername').value = username;
                document.getElementById('uPassword').value = password;
                document.getElementById('uRole').value = role;
                
                toggleUserDetailFields(role);
                
                if (role !== 'admin') {
                    document.getElementById('uDisplayName').value = display;
                    document.getElementById('uDeptId').value = dept;
                    if (role === 'student') {
                        document.getElementById('uClass').value = uClass;
                    }
                }
            } else {
                toggleUserDetailFields('student'); // Default student layout on add
            }

            const modal = new bootstrap.Modal(document.getElementById('userModal'));
            modal.show();
        };

        const toggleUserDetailFields = (role) => {
            const detailFields = document.getElementById('uDetailFields');
            const classField = document.getElementById('uClassField');
            
            if (role === 'admin') {
                detailFields.style.display = 'none';
                document.getElementById('uDisplayName').required = false;
                document.getElementById('uDeptId').required = false;
                document.getElementById('uClass').required = false;
            } else {
                detailFields.style.display = 'block';
                document.getElementById('uDisplayName').required = true;
                document.getElementById('uDeptId').required = true;
                
                if (role === 'student') {
                    classField.style.display = 'block';
                    document.getElementById('uClass').required = true;
                } else {
                    classField.style.display = 'none';
                    document.getElementById('uClass').required = false;
                }
            }
        };

        const handleUserSubmit = async (e) => {
            e.preventDefault();
            const username = document.getElementById('uUsername').value.trim();
            const password = document.getElementById('uPassword').value;
            const role = document.getElementById('uRole').value;
            const display = document.getElementById('uDisplayName').value.trim();
            const dept = document.getElementById('uDeptId').value;
            const uClass = document.getElementById('uClass').value.trim();
            const isEdit = document.getElementById('userIsEdit').value === '1';
            const oldUsername = document.getElementById('userOldUsername').value;

            try {
                const res = await fetch('api/api_admin.php?action=create_login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        username: username,
                        password: password,
                        role: role,
                        display_name: display,
                        dept_id: dept,
                        class: uClass,
                        is_edit: isEdit,
                        old_username: oldUsername
                    })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
                    await fetchDropdownMetadata();
                    loadUsersList();
                    loadStats();
                } else {
                    alert('Error saving user: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('An error occurred.');
            }
        };

        window.deleteUser = async (username) => {
            if (confirm(`Are you sure you want to delete user ${username}? All records, including student details, staff details, and feedback records, will be wiped.`)) {
                try {
                    const res = await fetch('api/api_admin.php?action=delete_user', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ username: username })
                    });
                    const data = await res.json();
                    if (data.status === 'success') {
                        await fetchDropdownMetadata();
                        loadUsersList();
                        loadStats();
                    } else {
                        alert('Delete failed: ' + data.message);
                    }
                } catch (err) {
                    console.error(err);
                    alert('An error occurred.');
                }
            }
        };

        // Reset Feedback handler
        const handleResetFeedback = async () => {
            if (confirm('WARNING: Are you sure you want to reset all feedback results? This will permanently delete all student responses in the database!')) {
                if (confirm('DOUBLE-CONFIRMATION: Do you absolutely want to clear all feedback submissions? This action is irreversible.')) {
                    try {
                        const res = await fetch('api/api_admin.php?action=reset_feedback', {
                            method: 'POST'
                        });
                        const data = await res.json();
                        if (data.status === 'success') {
                            alert(data.message);
                            initAdminPortal(); // Reload page analytics and counts
                        } else {
                            alert('Reset failed: ' + data.message);
                        }
                    } catch (err) {
                        console.error(err);
                        alert('An error occurred during reset.');
                    }
                }
            }
        };

        // PDF Export function
        async function exportAnalyticsToPdf() {
            if (!adminChartInstance) {
                alert('No chart data available to export.');
                return;
            }
            
            // Get currently loaded filter values to keep headers aligned with data
            const deptSelect = document.getElementById('resDeptFilter');
            let selectedDeptName = 'All Departments';
            for (let i = 0; i < deptSelect.options.length; i++) {
                if (deptSelect.options[i].value === currentLoadedDeptId) {
                    selectedDeptName = deptSelect.options[i].text;
                    break;
                }
            }
            
            const courseSelect = document.getElementById('resCourseFilter');
            let selectedCourseText = 'All Courses';
            for (let i = 0; i < courseSelect.options.length; i++) {
                if (courseSelect.options[i].value === currentLoadedCourseId) {
                    selectedCourseText = courseSelect.options[i].text;
                    break;
                }
            }
            
            const chartImageBase64 = adminChartInstance.toBase64Image();
            
            // Pre-load and decode image to ensure html2canvas captures it correctly
            await new Promise((resolve) => {
                const img = new Image();
                img.onload = resolve;
                img.onerror = resolve;
                img.src = chartImageBase64;
            });
            
            const tableRowsHtml = lastAnalyticsData.map((q, idx) => `
                <tr style="border-bottom: 1px solid #cbd5e1;">
                    <td style="padding: 10px 8px; color: #475569; font-weight: bold; font-family: Arial, sans-serif; font-size: 13px;">Q${idx + 1}</td>
                    <td style="padding: 10px 8px; color: #0f172a; font-family: Arial, sans-serif; font-size: 13px;">${q.question_text}</td>
                    <td style="padding: 10px 8px; text-align: right; color: #0f172a; font-weight: bold; font-family: Arial, sans-serif; font-size: 13px;">${parseFloat(q.average_rating).toFixed(2)} / 5.00</td>
                </tr>
            `).join('');
            
            const commentsHtml = lastCommentsData.length === 0
                ? '<p style="color: #64748b; font-style: italic; text-align: center; padding: 25px; border: 1px dashed #cbd5e1; border-radius: 8px; font-family: Arial, sans-serif;">No comments submitted yet.</p>'
                : lastCommentsData.map(c => `
                    <div style="padding: 12px; border-bottom: 1px solid #e2e8f0; margin-bottom: 10px; background: #f8fafc; border-radius: 6px; font-family: Arial, sans-serif; box-sizing: border-box;">
                        <table style="width: 100%; margin-bottom: 6px; border-collapse: collapse;">
                            <tr>
                                <td style="font-weight: bold; color: #0f172a; font-size: 13px; padding: 0;">Course: ${c.courseid}</td>
                                <td style="text-align: right; padding: 0;">
                                    <span style="color: #047857; font-weight: bold; background-color: #d1fae5; padding: 2px 8px; border-radius: 4px; border: 1px solid #a7f3d0; font-size: 11px;">Rating: ${c.response_value}</span>
                                </td>
                            </tr>
                        </table>
                        <p style="margin: 0 0 6px 0; color: #334155; font-size: 13px; line-height: 1.4;">${c.Question_text}</p>
                        <small style="color: #64748b; font-size: 11px;">Submitted by student: ${c.studentid}</small>
                    </div>
                `).join('');

            // Create temporary container
            const tempDiv = document.createElement('div');
            tempDiv.id = 'tempPdfDiv';
            tempDiv.style.position = 'fixed';
            tempDiv.style.left = '0';
            tempDiv.style.top = '0';
            tempDiv.style.width = '700px';
            tempDiv.style.background = '#ffffff';
            tempDiv.style.color = '#0f172a';
            tempDiv.style.padding = '30px';
            tempDiv.style.boxSizing = 'border-box';
            tempDiv.style.zIndex = '-9999';
            
            tempDiv.innerHTML = `
                <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #94a3b8; padding-bottom: 15px; font-family: Arial, sans-serif;">
                    <h1 style="color: #0f172a; font-size: 24px; margin: 0 0 5px 0; font-weight: bold;">Course Feedback System</h1>
                    <h3 style="color: #475569; font-size: 15px; margin: 0 0 8px 0; font-weight: bold;">Overall Rating Analytics Report</h3>
                    <p style="color: #64748b; font-size: 11px; margin: 0;">Generated on: ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</p>
                </div>
                
                <div style="margin-bottom: 25px; font-family: Arial, sans-serif;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <tr>
                            <td style="padding: 6px 0; font-weight: bold; width: 100px; color: #475569;">Department:</td>
                            <td style="padding: 6px 0; color: #0f172a; border-bottom: 1px solid #e2e8f0;">${selectedDeptName}</td>
                            <td style="width: 50px;"></td>
                            <td style="padding: 6px 0; font-weight: bold; width: 100px; color: #475569;">Course:</td>
                            <td style="padding: 6px 0; color: #0f172a; border-bottom: 1px solid #e2e8f0;">${selectedCourseText}</td>
                        </tr>
                    </table>
                </div>

                <!-- Chart Block -->
                <div style="background-color: #070b19; padding: 20px; border-radius: 12px; text-align: center; margin-bottom: 30px; box-sizing: border-box; font-family: Arial, sans-serif;">
                    <h4 style="color: #f8fafc; font-size: 13px; margin: 0 0 15px 0; font-weight: bold; text-align: left;">Feedback Scores Visualization</h4>
                    <img src="${chartImageBase64}" style="width: 100%; max-height: 250px; object-fit: contain; display: block; margin: 0 auto;">
                </div>

                <!-- Detailed Ratings Table -->
                <div style="margin-bottom: 30px; font-family: Arial, sans-serif;">
                    <h4 style="color: #0f172a; font-size: 15px; margin: 0 0 12px 0; font-weight: bold; border-bottom: 2px solid #cbd5e1; padding-bottom: 6px;">Detailed Ratings Breakdown</h4>
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background-color: #f8fafc; border-bottom: 2px solid #94a3b8;">
                                <th style="padding: 8px; text-align: left; font-weight: bold; color: #475569; width: 60px;">ID</th>
                                <th style="padding: 8px; text-align: left; font-weight: bold; color: #475569;">Evaluation Statement</th>
                                <th style="padding: 8px; text-align: right; font-weight: bold; color: #475569; width: 130px;">Average Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${tableRowsHtml}
                        </tbody>
                    </table>
                </div>

                <!-- Comments Feed -->
                <div style="font-family: Arial, sans-serif; page-break-before: auto; box-sizing: border-box;">
                    <h4 style="color: #0f172a; font-size: 15px; margin: 0 0 15px 0; font-weight: bold; border-bottom: 2px solid #cbd5e1; padding-bottom: 6px;">Student Written Comments</h4>
                    <div style="margin-top: 10px; box-sizing: border-box;">
                        ${commentsHtml}
                    </div>
                </div>
            `;
            
            document.body.appendChild(tempDiv);

            const activeCourse = currentLoadedCourseId;
            const opt = {
                margin:       [0.4, 0.4],
                filename:     `CFS_Feedback_Report_${activeCourse}.pdf`,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { 
                    scale: 2, 
                    useCORS: true,
                    logging: false
                },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
            };

            // Capture the printable div and save as PDF
            html2pdf().set(opt).from(tempDiv).save().then(() => {
                document.body.removeChild(tempDiv);
            }).catch(err => {
                console.error('PDF export failed:', err);
                document.body.removeChild(tempDiv);
            });
        }
    </script>
</body>
</html>
