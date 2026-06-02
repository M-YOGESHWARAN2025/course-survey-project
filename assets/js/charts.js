// assets/js/charts.js
// Handles analytics chart rendering, student tracking, and question management in staff.php

let currentCourseId = '';
let currentCourseName = '';
let myChart = null;

document.addEventListener('DOMContentLoaded', () => {
    // Only run if on staff dashboard
    if (window.location.pathname.includes('staff.php')) {
        loadStaffCourses();
        
        // Back to courses button
        document.getElementById('backToCoursesBtn').addEventListener('click', () => {
            document.getElementById('courseDashboardContainer').style.display = 'none';
            document.getElementById('courseListContainer').style.display = 'block';
            loadStaffCourses(); // Refresh courses list
        });

        // Setup Form Submit Listener
        const questionForm = document.getElementById('questionForm');
        if (questionForm) {
            questionForm.addEventListener('submit', handleQuestionSubmit);
        }
    }
});

// Load and render all courses assigned to this staff member
const loadStaffCourses = async () => {
    const grid = document.getElementById('courseListGrid');
    grid.innerHTML = '<div class="col-12 text-center my-5"><div class="spinner-border text-info" role="status"></div></div>';
    
    try {
        const res = await fetch('api/api_staff.php?action=courses');
        const data = await res.json();
        
        if (data.status === 'success') {
            grid.innerHTML = '';
            const courses = data.courses;
            
            if (courses.length === 0) {
                grid.innerHTML = '<div class="col-12 text-center"><p class="text-muted">You are not currently assigned to teach any courses.</p></div>';
                return;
            }
            
            courses.forEach(c => {
                const escapedName = c.name.replace(/'/g, "\\'");
                grid.innerHTML += `
                    <div class="col-md-4 mb-4">
                        <div class="glass-panel p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-info bg-opacity-25 text-neon-blue border border-info border-opacity-50 px-2.5 py-1 rounded">${c.id}</span>
                            </div>
                            <h4 class="mb-4 flex-grow-1 text-light">${c.name}</h4>
                            <button class="btn btn-neon w-100 mt-auto" onclick="enterCourseDashboard('${c.id}', '${escapedName}')">
                                <i class="fa-solid fa-arrow-right me-1"></i> Enter Dashboard
                            </button>
                        </div>
                    </div>
                `;
            });
        } else {
            grid.innerHTML = `<div class="col-12 text-center text-danger"><p>Error: ${data.message}</p></div>`;
        }
    } catch (err) {
        console.error('Error loading courses:', err);
        grid.innerHTML = '<div class="col-12 text-center text-danger"><p>Failed to load courses.</p></div>';
    }
};

// Transition page to the specific course's dashboard
const enterCourseDashboard = (courseId, courseName) => {
    currentCourseId = courseId;
    currentCourseName = courseName;
    
    document.getElementById('courseDashboardTitle').innerText = `${courseId} : ${courseName}`;
    document.getElementById('courseDashboardSub').innerText = 'Manage questions, view analytics, and track student response rates.';
    
    document.getElementById('courseListContainer').style.display = 'none';
    document.getElementById('courseDashboardContainer').style.display = 'block';
    
    // Switch to first tab (Analytics)
    const analyticsTab = document.getElementById('analytics-tab');
    bootstrap.Tab.getInstance(analyticsTab)?.show() || new bootstrap.Tab(analyticsTab).show();
    
    // Load dashboard sub-components
    refreshDashboardData();
};

const refreshDashboardData = () => {
    renderCourseChart(currentCourseId);
    renderCourseComments(currentCourseId);
    renderCourseQuestionsTable(currentCourseId);
    renderCourseSubmissionsTable(currentCourseId);
};

// Render Feedback Chart for Course
const renderCourseChart = async (courseId) => {
    try {
        const res = await fetch(`api/api_staff.php?action=analytics&course_id=${courseId}`);
        const result = await res.json();
        
        if (result.status === 'success') {
            const data = result.data;
            const labels = data.map((q, idx) => `Q${idx + 1}`);
            const dataPoints = data.map(q => q.average_rating);
            
            const canvas = document.getElementById('mainChart');
            const ctx = canvas.getContext('2d');
            
            if (myChart) myChart.destroy();
            
            Chart.defaults.color = '#94a3b8';
            Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';
            
            myChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Average Rating (Out of 5)',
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
                                    return data[index].question_text;
                                }
                            }
                        }
                    }
                }
            });
        }
    } catch (err) {
        console.error('Error rendering chart:', err);
    }
};

// Load and Render Comments for Course
const renderCourseComments = async (courseId) => {
    const commentsList = document.getElementById('commentsList');
    commentsList.innerHTML = '<div class="text-center my-3"><div class="spinner-border text-info spinner-border-sm" role="status"></div></div>';
    
    try {
        const res = await fetch(`api/api_staff.php?action=comments&course_id=${courseId}`);
        const data = await res.json();
        
        commentsList.innerHTML = '';
        if (data.status === 'success') {
            const comments = data.comments;
            if (comments.length === 0) {
                commentsList.innerHTML = '<p class="text-muted small text-center my-5">No feedback comments submitted yet.</p>';
                return;
            }
            
            comments.forEach(c => {
                commentsList.innerHTML += `
                    <div class="mb-3 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.05) !important;">
                        <div class="d-flex justify-content-between mb-1">
                            <small class="text-neon-blue fw-bold">${c.studentid}</small>
                            <span class="badge-glass-success py-1 px-2.5 small fw-bold">${c.response_value}</span>
                        </div>
                        <p class="mb-0 small text-light fw-medium">${c.Question_text}</p>
                    </div>
                `;
            });
        }
    } catch (err) {
        console.error('Error loading comments:', err);
        commentsList.innerHTML = '<p class="text-danger small">Failed to load submissions.</p>';
    }
};

// Load Questions specifically for selected course
const renderCourseQuestionsTable = async (courseId) => {
    const tbody = document.getElementById('questionsTableBody');
    tbody.innerHTML = '<tr><td colspan="3" class="text-center"><div class="spinner-border text-info spinner-border-sm" role="status"></div></td></tr>';
    
    try {
        const res = await fetch('api/api_staff.php?action=questions');
        const data = await res.json();
        
        if (data.status === 'success') {
            tbody.innerHTML = '';
            // Filter questions for the selected course ID
            const questions = data.questions.filter(q => q.courseid === courseId);
            
            if (questions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-4">No questions defined for this course. Click Add Question above!</td></tr>';
                return;
            }
            
            questions.forEach((q, idx) => {
                const escapedText = q.text.replace(/'/g, "\\'");
                tbody.innerHTML += `
                    <tr>
                        <td class="fw-bold text-neon-blue">Q${idx + 1}</td>
                        <td class="text-light">${q.text}</td>
                        <td class="text-end">
                            <button class="btn-action-edit me-1" onclick="prepareQuestionModal('edit', ${q.id}, '${escapedText}')" title="Edit Question"><i class="fa-solid fa-pen fa-xs"></i> Edit</button>
                            <button class="btn-action-delete" onclick="deleteCourseQuestion(${q.id})" title="Delete Question"><i class="fa-solid fa-trash fa-xs"></i> Delete</button>
                        </td>
                    </tr>
                `;
            });
        }
    } catch (err) {
        console.error('Error rendering questions:', err);
        tbody.innerHTML = '<tr><td colspan="3" class="text-center text-danger">Failed to load questions.</td></tr>';
    }
};

// Load Student Submissions list for selected course
const renderCourseSubmissionsTable = async (courseId) => {
    const tbody = document.getElementById('submissionsTableBody');
    tbody.innerHTML = '<tr><td colspan="4" class="text-center"><div class="spinner-border text-info spinner-border-sm" role="status"></div></td></tr>';
    
    try {
        const res = await fetch(`api/api_staff.php?action=submission_status&course_id=${courseId}`);
        const data = await res.json();
        
        if (data.status === 'success') {
            tbody.innerHTML = '';
            const students = data.students;
            
            if (students.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">No students are currently enrolled in this course department.</td></tr>';
                return;
            }
            
            students.forEach(s => {
                const statusBadge = s.submitted == 1
                    ? '<span class="badge-glass-success"><i class="fa-solid fa-check me-1"></i> Submitted</span>'
                    : '<span class="badge-glass-warning"><i class="fa-solid fa-hourglass-start me-1"></i> Pending</span>';
                
                tbody.innerHTML += `
                    <tr>
                        <td class="fw-bold text-light">${s.username}</td>
                        <td>${s.display_name}</td>
                        <td class="text-muted">${s.class}</td>
                        <td>${statusBadge}</td>
                    </tr>
                `;
            });
        } else {
            tbody.innerHTML = `<tr><td colspan="4" class="text-center text-danger">${data.message}</td></tr>`;
        }
    } catch (err) {
        console.error('Error loading submissions status:', err);
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Failed to load submissions status.</td></tr>';
    }
};

// Manage Questions operations
window.prepareQuestionModal = (action, id = null, text = '') => {
    document.getElementById('qId').value = '';
    document.getElementById('qText').value = '';
    document.getElementById('qCourseId').value = currentCourseId;
    document.getElementById('qModalTitle').innerText = action === 'add' ? 'Add New Question' : 'Edit Question';
    
    if (action === 'edit') {
        document.getElementById('qId').value = id;
        document.getElementById('qText').value = text;
    }
    
    const modal = new bootstrap.Modal(document.getElementById('questionModal'));
    modal.show();
};

const handleQuestionSubmit = async (e) => {
    e.preventDefault();
    const id = document.getElementById('qId').value;
    const text = document.getElementById('qText').value.trim();
    
    try {
        let res;
        if (id) {
            // Edit
            res = await fetch('api/api_staff.php?action=edit_question', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, question_text: text })
            });
        } else {
            // Add
            res = await fetch('api/api_staff.php?action=add_question', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ course_id: currentCourseId, question_text: text })
            });
        }
        
        const data = await res.json();
        if (data.status === 'success') {
            bootstrap.Modal.getInstance(document.getElementById('questionModal')).hide();
            refreshDashboardData();
        } else {
            alert('Save failed: ' + data.message);
        }
    } catch (err) {
        console.error('Error saving question:', err);
        alert('An error occurred while saving.');
    }
};

window.deleteCourseQuestion = async (id) => {
    if (confirm('Are you sure you want to delete this question? All submitted feedback answers for it will also be deleted.')) {
        try {
            const res = await fetch('api/api_staff.php?action=delete_question', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            });
            const data = await res.json();
            
            if (data.status === 'success') {
                refreshDashboardData();
            } else {
                alert('Delete failed: ' + data.message);
            }
        } catch (err) {
            console.error('Error deleting question:', err);
            alert('An error occurred while deleting.');
        }
    }
};
