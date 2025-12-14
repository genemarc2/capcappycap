<?php
session_start();
include 'includes/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $password = md5($conn->real_escape_string($_POST['password']));
    $role = $_POST['role'];

    $sql = "SELECT * FROM users WHERE username='$username' AND password='$password' AND role='$role'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username, password, or role.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>The Brew Cafe | Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* --- Body & Background --- */
body {
    background-color: #f0f0f0; /* very light gray background */
    font-family: 'Poppins', sans-serif;
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    text-align: center;
    position: relative;
}
body::before {
    content: "";
    background: url('assets/images/coffee-bg.jpg') no-repeat center center/cover;
    opacity: 0.05; /* very subtle */
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: -1;
}

/* --- Logo --- */
.logo {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    border: 3px solid #000000; /* black border */
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    background: #FFFFFF;
    object-fit: cover;
    margin-bottom: 1rem;
    transition: transform 0.3s ease;
}
.logo:hover { transform: scale(1.1); }

/* --- Heading --- */
h3 {
    font-weight: bold;
    letter-spacing: 1px;
    margin-bottom: 1.5rem;
    color: #000000; /* black text */
}

/* --- Role Selection Buttons --- */
.role-btn {
    background: #ffffff;
    border: 2px solid #000000;
    color: #000000;
    padding: 12px;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 150px;
    font-weight: 500;
    box-shadow: 0 3px 6px rgba(0,0,0,0.1);
}
.role-btn.active, .role-btn:hover {
    background: #000000;
    color: #ffffff;
    border-color: #000000;
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.2);
}

/* --- Login Card --- */
.login-card {
    background: #ffffff; /* white card */
    border-radius: 20px;
    padding: 2rem;
    width: 100%;
    max-width: 400px;
    color: #000000; /* black text */
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    margin-top: 1.5rem;
    display: none;
    animation: fadeIn 0.5s ease forwards;
}

/* --- Fade-in Animation --- */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* --- Form Inputs --- */
.form-control {
    background: #f5f5f5; /* light gray */
    border: 1px solid #ddd;
    color: #000000; /* black text */
    border-radius: 8px;
    transition: all 0.3s ease;
}
.form-control:focus {
    background: #ffffff;
    color: #000000;
    box-shadow: 0 0 8px rgba(0,0,0,0.1);
    border-color: #000000;
}

/* --- Login Button --- */
.btn-coffee {
    background-color: #000000; /* black button */
    border: none;
    color: #ffffff;
    font-weight: bold;
    border-radius: 8px;
    transition: all 0.3s ease;
}
.btn-coffee:hover {
    background-color: #333333;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.2);
}

/* --- Alerts --- */
.alert {
    font-size: 0.9rem;
    background-color: #ff4d4d; /* subtle red for error */
    color: #ffffff;
    border: none;
    border-radius: 8px;
    padding: 0.5rem 1rem;
}

/* --- Small Buttons --- */
.btn-sm-custom {
    font-size: 0.8rem;
    padding: 4px 10px;
    border-radius: 8px;
    border: 1px solid #000000;
    background: #ffffff;
    color: #000000;
    transition: all 0.3s ease;
}
.btn-sm-custom:hover {
    background: #000000;
    color: #ffffff;
    transform: translateY(-2px);
}

/* --- Links --- */
a {
    color: #000000;
    transition: color 0.3s ease;
}
a:hover { color: #333333; }

/* --- Responsive tweaks --- */
@media (max-width: 500px) {
    .role-btn { width: 120px; padding: 10px; }
    .login-card { padding: 1.5rem; }
}
</style>
</head>
<body>

<img src="assets/images/logo.png" alt="The Brew Cafe Logo" class="logo">
<h3>Welcome to The Brew Cafe</h3>

<div class="d-flex justify-content-center gap-3 mb-3" id="roleSelection">
    <button class="role-btn" onclick="chooseRole('admin')">Admin</button>
    <button class="role-btn" onclick="chooseRole('cashier')">Cashier</button>
</div>

<div class="login-card" id="loginForm">
    <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="role" id="roleInput">

        <div class="mb-3 text-start">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required>
        </div>

        <div class="mb-3 text-start">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-coffee w-100 text-white fw-bold">Login</button>
    </form>

    <div class="d-flex justify-content-between mt-3">
        <a href="change_password.php" class="btn btn-sm-custom fw-bold">Change Password</a>
        <a href="create_account.php" class="btn btn-sm-custom fw-bold">Create Account</a>
    </div>
</div>

<script>
function chooseRole(role) {
    const roleInput = document.getElementById('roleInput');
    const form = document.getElementById('loginForm');
    const roleSelection = document.getElementById('roleSelection');

    if (form.style.display === 'block' && roleInput.value === role) {
        form.style.display = 'none';
        roleInput.value = '';
        document.querySelectorAll('.role-btn').forEach(btn => btn.classList.remove('active'));
        roleSelection.style.display = 'flex';
        return;
    }

    roleInput.value = role;
    form.style.display = 'block';
    document.querySelectorAll('.role-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    roleSelection.style.display = 'none';
}
</script>
</body>
</html>
