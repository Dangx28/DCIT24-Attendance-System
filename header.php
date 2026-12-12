<?php
// header.php - Top of every page: <head>, school banner, navigation bar, and flash message.
// Set $page_title in the page BEFORE including this file.

// ---- EDIT THESE to match your school ----
$school_name = 'Dash-Four State University';
$school_tag  = 'Student Attendance Management System';
// -----------------------------------------

$page_title = $page_title ?? 'Attendance System';
$logged_in  = isset($_SESSION['user_id']);
$role       = $_SESSION['role'] ?? '';
$current    = basename($_SERVER['PHP_SELF']); // used to highlight the active link
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | <?= e($school_name) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Thin top bar -->
<div class="topbar">
    <div class="topbar-inner">
        <span>Office of the Registrar &middot; Attendance Services</span>
        <span><?= e(date('l, F j, Y')) ?></span>
    </div>
</div>

<!-- School banner: replace images/logo.png with your school logo -->
<header class="site-header">
    <div class="site-header-inner">
        <img src="images/logo.png" alt="School logo" class="logo">
        <div>
            <div class="school-name"><?= e($school_name) ?></div>
            <div class="school-tag"><?= e($school_tag) ?></div>
        </div>
    </div>
</header>

<!-- Main navigation -->
<nav class="mainnav">
    <div class="mainnav-inner">
        <div class="links">
        <?php if ($logged_in): ?>
            <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="checkin.php"   class="<?= $current === 'checkin.php'   ? 'active' : '' ?>">Check-in</a>
            <a href="records.php"   class="<?= $current === 'records.php'   ? 'active' : '' ?>">
                <?= $role === 'instructor' ? 'Attendance Records' : 'My Records' ?></a>
            <?php if ($role === 'instructor'): // instructor-only link ?>
                <a href="configure.php" class="<?= $current === 'configure.php' ? 'active' : '' ?>">Configuration</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="index.php"    class="<?= $current === 'index.php'    ? 'active' : '' ?>">Sign In</a>
            <a href="register.php" class="<?= $current === 'register.php' ? 'active' : '' ?>">Student Registration</a>
        <?php endif; ?>
        </div>
        <?php if ($logged_in): ?>
            <div class="user-box">
                <span><?= e($_SESSION['full_name']) ?> (<?= e(ucfirst($role)) ?>)</span>
                <a href="logout.php">Sign Out</a>
            </div>
        <?php endif; ?>
    </div>
</nav>

<main class="container">
<?php
// Show the flash message once, then remove it so it doesn't appear again
if (isset($_SESSION['flash'])):
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
