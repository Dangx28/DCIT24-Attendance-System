<?php
// db.php - Shared setup file. Every page includes this first.
// It starts the session and connects to MySQL using PDO.

session_start();                          // needed for login + flash messages
date_default_timezone_set('Asia/Manila'); // so date()/time() match local time

try {
    // Create the PDO connection and store it in $pdo
    $pdo = new PDO(
        'mysql:host=localhost;dbname=attendance_db;charset=utf8mb4',
        'root',   // default XAMPP username
        '',       // default XAMPP password is empty
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw errors so try/catch works
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as ['column' => value]
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Is MySQL running in XAMPP and did you import database.sql? '
        . htmlspecialchars($e->getMessage()));
}

// Small helper: safely print text in HTML (prevents XSS)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Small helper: save a one-time message ("flash") to show on the next page load
// $type is 'success' or 'error'
function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
