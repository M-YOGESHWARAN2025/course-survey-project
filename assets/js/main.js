// assets/js/main.js
// Handles user login and logout requests via AJAX

const handleLogin = async (e) => {
    e.preventDefault();
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;

    if (!username || !password) {
        return alert('Please fill in all fields.');
    }

    try {
        const res = await fetch('api/login.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ username, password })
        });
        
        const data = await res.json();
        
        if (data.status === 'success') {
            // Redirect based on role
            if (data.role === 'student') window.location.href = 'student.php';
            else if (data.role === 'staff') window.location.href = 'staff.php';
            else if (data.role === 'admin') window.location.href = 'admin.php';
        } else {
            alert(data.message || 'Login failed. Please try again.');
        }
    } catch (err) {
        console.error(err);
        alert('An error occurred during login. Please try again later.');
    }
};

const logout = async () => {
    try {
        const res = await fetch('api/logout.php');
        const data = await res.json();
        if (data.status === 'success') {
            window.location.href = 'index.php';
        } else {
            alert('Logout failed: ' + data.message);
        }
    } catch (err) {
        console.error(err);
        window.location.href = 'index.php'; // Force redirect anyway
    }
};

// Bind Login Form if it exists
document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    // Bind Logout buttons
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('#logoutBtn');
        if (btn) {
            logout();
        }
    });
});
