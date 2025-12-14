<?php
include 'includes/db.php';
session_start();

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($conn->real_escape_string($_POST['username']));
    $password = trim($conn->real_escape_string($_POST['password']));
    $confirm = trim($conn->real_escape_string($_POST['confirm']));
    $role = $_POST['role'];

    // Check if passwords match
    if ($password !== $confirm) {
        $message = "<div class='alert alert-danger'>Passwords do not match.</div>";
    } else {
        // Check if username already exists
        $check = $conn->query("SELECT * FROM users WHERE username='$username'");
        if ($check->num_rows > 0) {
            $message = "<div class='alert alert-warning'>Username already exists. Please choose another.</div>";
        } else {
            $hashed = md5($password);
            $sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed', '$role')";
            if ($conn->query($sql)) {
                $message = "<div class='alert alert-success'>Account created successfully! <a href='login.php' class='text-decoration-none fw-bold'>Login here</a>.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error creating account. Please try again.</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Account | The Brew Cafe</title>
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
}

/* --- Heading --- */
h3 {
    font-weight: bold;
    margin-bottom: 1rem;
    color: #000000; /* black text */
}

/* --- Card --- */
.card {
    background: #ffffff; /* white card */
    border-radius: 20px;
    padding: 2rem;
    width: 100%;
    max-width: 400px;
    color: #000000; /* black text */
    box-shadow: 0 10px 30px rgba(0,0,0,0.1); /* subtle shadow */
    animation: fadeIn 0.5s ease forwards;
}

/* --- Fade-in animation --- */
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
a {
    color: #000000; /* black text */
    text-decoration: none;
    transition: all 0.3s ease;
}
a:hover {
    color: #333333;
    text-decoration: underline;
}

/* --- Responsive tweaks --- */
@media (max-width: 500px) {
    .card { padding: 1.5rem; }
}
</style>
</head>
<body>
    <h3>Create an Account</h3>

    <div class="card mt-3">
        <?= $message ?>

        <form method="POST" action="">
            <div class="mb-3 text-start">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3 text-start">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <div class="mb-3 text-start">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm" class="form-control" required>
            </div>

            <div class="mb-3 text-start">
                <label class="form-label">Select Role</label>
                <select name="role" class="form-control" required>
                    <option value="cashier">Cashier</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <button type="submit" class="btn btn-coffee w-100 fw-bold">Create Account</button>

            <div class="mt-3 text-center">
                <a href="login.php" class="fw-bold">Back to Login</a>
            </div>
        </form>
    </div>
</body>
</html>
