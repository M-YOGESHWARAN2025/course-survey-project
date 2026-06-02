<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | CFS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=3.0">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-glass sticky-top py-3">
        <div class="container">
            <a class="navbar-brand text-gradient" href="#"><i class="fa-solid fa-graduation-cap me-2"></i>CFS Student Portal</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item me-3">
                        <span class="text-muted"><i class="fa-regular fa-user me-1"></i> <span id="userDisplay">Student</span></span>
                    </li>
                    <li class="nav-item">
                        <button id="logoutBtn" class="btn btn-neon-outline btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="text-gradient">My Courses</h2>
                <p class="text-muted">Select a course to submit your feedback.</p>
            </div>
        </div>

        <div class="row" id="courseList">
            <!-- Courses injected via JS -->
        </div>

        <!-- Feedback Form Modal -->
        <div class="modal fade" id="feedbackModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content glass-panel" style="background: var(--bg-dark);">
                    <div class="modal-header border-bottom-0">
                        <h5 class="modal-title text-gradient" id="modalCourseTitle">Submit Feedback</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="feedbackFormContainer">
                        <!-- Form injected via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        const session = {
            username: "<?php echo $_SESSION['username']; ?>",
            displayName: "<?php echo $_SESSION['display_name']; ?>",
            role: "student"
        };
        
        document.getElementById('userDisplay').innerText = session.displayName;
        let selectedCourseId = null;

        const renderCourses = async () => {
            const courseList = document.getElementById('courseList');
            courseList.innerHTML = '<div class="col-12 text-center my-5"><div class="spinner-border text-info" role="status"></div></div>';

            try {
                const res = await fetch('api/api_student.php?action=courses');
                const data = await res.json();
                
                if (data.status === 'success') {
                    courseList.innerHTML = '';
                    const courses = data.courses;
                    
                    if (courses.length === 0) {
                        courseList.innerHTML = '<div class="col-12 text-center"><p class="text-muted">No courses found for your department.</p></div>';
                        return;
                    }
                    
                    courses.forEach(course => {
                        const isSubmitted = course.submitted;
                        const badge = isSubmitted 
                            ? `<span class="badge-glass-success"><i class="fa-solid fa-check-circle me-1"></i> Submitted</span>` 
                            : `<span class="badge-glass-warning"><i class="fa-solid fa-clock me-1"></i> Pending</span>`;
                        
                        const btnState = isSubmitted ? 'disabled' : '';
                        const btnText = isSubmitted ? 'Feedback Recorded' : 'Give Feedback';
                        const btnClass = isSubmitted ? 'btn-secondary' : 'btn-neon w-100';

                        courseList.innerHTML += `
                            <div class="col-md-4 mb-4">
                                <div class="glass-panel p-4 h-100 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h4 class="mb-1">${course.id}</h4>
                                            <small class="text-muted">${course.instructor || 'No Instructor assigned'}</small>
                                        </div>
                                        ${badge}
                                    </div>
                                    <h5 class="mb-4 flex-grow-1">${course.name}</h5>
                                    <button class="btn ${btnClass}" ${btnState} onclick="openFeedbackForm('${course.id}', '${course.name}')">
                                        ${btnText}
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    courseList.innerHTML = `<div class="col-12 text-center text-danger"><p>Error: ${data.message}</p></div>`;
                }
            } catch (err) {
                console.error(err);
                courseList.innerHTML = '<div class="col-12 text-center text-danger"><p>Failed to load courses.</p></div>';
            }
        };

        const openFeedbackForm = async (courseId, courseName) => {
            selectedCourseId = courseId;
            document.getElementById('modalCourseTitle').innerText = `Feedback for ${courseId}: ${courseName}`;
            document.getElementById('feedbackFormContainer').innerHTML = '<div class="text-center my-3"><div class="spinner-border text-info" role="status"></div></div>';
            
            try {
                const res = await fetch(`api/api_student.php?action=questions&course_id=${courseId}`);
                const data = await res.json();
                
                if (data.status === 'success') {
                    const questions = data.questions;
                    
                    if (questions.length === 0) {
                        document.getElementById('feedbackFormContainer').innerHTML = '<p class="text-warning text-center">No feedback questions defined for this course.</p>';
                        return;
                    }
                    
                    let formHtml = `<form id="submitFeedbackForm">`;
                    questions.forEach(q => {
                        formHtml += `<div class="mb-4">
                            <label class="form-label fw-bold">${q.text}</label>`;
                        
                        formHtml += `<select class="form-select" name="q_${q.id}" required>
                            <option value="" selected disabled>Select Rating...</option>
                            <option value="Excellent">Excellent</option>
                            <option value="Very Good">Very Good</option>
                            <option value="Good">Good</option>
                            <option value="Not Bad">Not Bad</option>
                        </select>`;
                        formHtml += `</div>`;
                    });
                    formHtml += `<button type="submit" class="btn btn-neon w-100 mt-2">Submit Feedback <i class="fa-solid fa-paper-plane ms-2"></i></button></form>`;
                    
                    document.getElementById('feedbackFormContainer').innerHTML = formHtml;
                    
                    const modal = new bootstrap.Modal(document.getElementById('feedbackModal'));
                    modal.show();

                    document.getElementById('submitFeedbackForm').addEventListener('submit', handleFeedbackSubmit);
                } else {
                    document.getElementById('feedbackFormContainer').innerHTML = `<p class="text-danger text-center">Error: ${data.message}</p>`;
                }
            } catch (err) {
                console.error(err);
                document.getElementById('feedbackFormContainer').innerHTML = '<p class="text-danger text-center">Failed to load questions.</p>';
            }
        };

        const handleFeedbackSubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const responses = {};
            for (let [key, value] of formData.entries()) {
                responses[key.replace('q_', '')] = value;
            }

            try {
                const res = await fetch('api/api_student.php?action=submit', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        course_id: selectedCourseId,
                        responses: responses
                    })
                });
                const data = await res.json();
                
                if (data.status === 'success') {
                    bootstrap.Modal.getInstance(document.getElementById('feedbackModal')).hide();
                    renderCourses();
                    alert('Feedback submitted successfully! Thank you.');
                } else {
                    alert('Submission failed: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('Error submitting feedback.');
            }
        };

        renderCourses();
    </script>
</body>
</html>
