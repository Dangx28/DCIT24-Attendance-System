<?php
// index.php - Module 1: Authentication Module (login page for Instructor and Student)
require 'db.php';

// If already logged in, skip the login page
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        if ($username === '' || $password === '') {
            // Validation: empty inputs
            flash('error', 'Please enter both username and password.');
        } else {
            // SELECT: find the user with this username (prepared statement prevents SQL injection)
            $stmt = $pdo->prepare('SELECT user_id, username, password, full_name, role FROM users WHERE username = ?');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // password_verify() compares the typed password with the stored hash
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true); // security: new session ID after login
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];

                if ($user['role'] === 'student') {
                    // SELECT: find the student record linked to this login account
                    $stmt = $pdo->prepare('SELECT student_id FROM students WHERE user_id = ?');
                    $stmt->execute([$user['user_id']]);
                    $_SESSION['student_id'] = $stmt->fetchColumn() ?: '';
                    header('Location: checkin.php');   // students go to check-in
                } else {
                    header('Location: dashboard.php'); // instructors go to dashboard
                }
                exit;
            } else {
                flash('error', 'Invalid username or password.');
            }
        }
    } catch (PDOException $e) {
        flash('error', 'Login failed: ' . $e->getMessage());
    }
}

$page_title = 'Login';
include 'header.php';
?>

<div class="auth-layout">

    <div class="auth-banner">
        <img src="images/login-banner.png" alt="School campus">
        <div class="auth-banner-text">
            <h2><?= e($school_name) ?></h2>
            <p>Student Attendance Management System</p>
        </div>
    </div>

    <div class="auth-panel">
        <h1>Sign In</h1>
        <p class="muted">Instructors and students, please enter your account credentials.</p>

        <form method="post" action="index.php">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password">

            <button type="submit" class="btn btn-block">Sign In</button>
        </form>
        <p class="auth-link">New student? <a href="register.php">Register for an account</a></p>
    </div>
</div>

<?php include 'footer.php'; ?>
