<?php
session_start();
include 'includes/db.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $current_password = md5($_POST['current_password']);
    $new_password = md5($_POST['new_password']);

    // Check if user exists and current password matches
    $sql = "SELECT * FROM users WHERE username='$username' AND password='$current_password'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        // Update password
        $update = "UPDATE users SET password='$new_password' WHERE username='$username'";
        if ($conn->query($update) === TRUE) {
            $message = "<div class='alert alert-success'>Password changed successfully.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error updating password.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Invalid username or current password.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>The Brew Cafe | Change Password</title>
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
}

/* --- Change Password Card --- */
.change-card {
    background: #ffffff; /* white card */
    border-radius: 20px;
    padding: 2rem;
    width: 100%;
    max-width: 400px;
    color: #000000; /* black text */
    box-shadow: 0 10px 30px rgba(0,0,0,0.1); /* subtle shadow */
}

/* --- Heading --- */
h3 {
    text-align: center;
    margin-bottom: 1.5rem;
    font-weight: bold;
    color: #000000; /* black text */
}

/* --- Form Inputs --- */
.form-control {
    background: #f5f5f5; /* light gray */
    border: 1px solid #ddd;
    color: #000000;
    border-radius: 8px;
    transition: all 0.3s ease;
}
.form-control:focus {
    background: #ffffff;
    color: #000000;
    box-shadow: 0 0 8px rgba(0,0,0,0.1);
    border-color: #000000;
}

/* --- Buttons --- */
.btn-coffee {
    background-color: #000000; /* black button */
    color: #ffffff;
    border: none;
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
    border: none;
    border-radius: 8px;
    padding: 0.5rem 1rem;
}

/* --- Back to Login Link --- */
a.btn-outline-light {
    background: #ffffff;
    color: #000000;
    border: 1px solid #000000;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.3s ease;
}
a.btn-outline-light:hover {
    background: #000000;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.2);
}

/* --- Responsive tweaks --- */
@media (max-width: 500px) {
    .change-card { padding: 1.5rem; }
}
</style>
</head>
<body>
    <div class="change-card">
        <h3>Change Password</h3>

        <?= $message ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-coffee w-100 text-white fw-bold">Update Password</button>
        </form>

        <div class="text-center mt-3">
            <a href="login.php" class="btn btn-outline-light w-100 fw-bold">Back to Login</a>
        </div>
    </div>
</body>
</html>
