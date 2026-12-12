<?php
// register.php - Student registration
// A student on the class list creates a login linked to their Student ID.
require 'db.php';

// Already logged in? No need to register
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$student_id = '';
$username   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';
    $error      = '';

    // Validation: empty inputs, username format, password length, password match
    if ($student_id === '' || $username === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $error = 'Username must be 3-50 characters: letters, numbers, or underscore only.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    }

    try {
        if ($error === '') {
            // SELECT: the Student ID must exist on the class list
            $stmt = $pdo->prepare('SELECT full_name, status, user_id FROM students WHERE student_id = ?');
            $stmt->execute([$student_id]);
            $student = $stmt->fetch();

            if (!$student) {
                $error = 'Student ID not found. Ask your instructor to add you first.';
            } elseif ($student['status'] !== 'Active') {
                $error = 'This student is ' . $student['status'] . ' and cannot register.';
            } elseif ($student['user_id'] !== null) {
                $error = 'This Student ID already has an account.';
            }
        }

        if ($error === '') {
            // SELECT: is the username already taken?
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'That username is already taken.';
            }
        }

        if ($error === '') {
            // Two queries must succeed together, so use a transaction
            $pdo->beginTransaction();

            // INSERT: create the login account (password is hashed, never stored as plain text)
            $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'student')");
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $student['full_name']]);
            $new_user_id = $pdo->lastInsertId();

            // UPDATE: link the new account to the student record
            $stmt = $pdo->prepare('UPDATE students SET user_id = ? WHERE student_id = ?');
            $stmt->execute([$new_user_id, $student_id]);

            $pdo->commit();

            flash('success', 'Account created! You can now log in.');
            header('Location: index.php');
            exit;
        }

        flash('error', $error);

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack(); // undo the INSERT if the UPDATE failed
        }
        if ($e->getCode() === '23000') {
            flash('error', 'That username is already taken.');
        } else {
            flash('error', 'Registration failed: ' . $e->getMessage());
        }
    }
}

$page_title = 'Register';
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
        <h1>Student Registration</h1>
        <p class="muted">Enter the Student ID on file with your instructor to create your account.</p>

        <form method="post" action="register.php">
            <label for="student_id">Student ID</label>
            <input type="text" id="student_id" name="student_id" placeholder="e.g. 2024-0003" value="<?= e($student_id) ?>" autofocus>

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password">

            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password">

            <button type="submit" class="btn btn-block">Create Account</button>
        </form>
        <p class="auth-link">Already registered? <a href="index.php">Sign in</a></p>
    </div>
</div>

<?php include 'footer.php'; ?>
