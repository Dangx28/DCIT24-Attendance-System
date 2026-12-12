<?php
// configure.php - Module 4: Attendance Configuration Module (Instructor only)
// Section A: Session Management   Section B: Student Status Configuration
require 'db.php';

// Must be logged in AND be an instructor
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
if ($_SESSION['role'] !== 'instructor') {
    flash('error', 'Only instructors can access the configuration page.');
    header('Location: dashboard.php');
    exit;
}

// ---------- HANDLE FORM ACTIONS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_session') {
            // ----- Create a new session -----
            $subject = trim($_POST['subject_name'] ?? '');
            $date    = $_POST['session_date'] ?? '';
            $start   = $_POST['start_time'] ?? '';
            $end     = $_POST['end_time'] ?? '';

            if ($subject === '' || $date === '' || $start === '' || $end === '') {
                flash('error', 'Please fill in all session fields.');
            } elseif ($end <= $start) {
                flash('error', 'End time must be later than start time.');
            } else {
                // INSERT: create the session (new sessions start as Open)
                $stmt = $pdo->prepare(
                    "INSERT INTO attendance_sessions (instructor_id, subject_name, session_date, start_time, end_time, status)
                     VALUES (?, ?, ?, ?, ?, 'Open')"
                );
                $stmt->execute([$_SESSION['user_id'], $subject, $date, $start, $end]);
                flash('success', 'Session created and opened.');
            }

        } elseif ($action === 'toggle_session') {
            // ----- Open / Close a session -----
            $session_id = (int)($_POST['session_id'] ?? 0);
            $new_status = $_POST['new_status'] ?? '';

            if ($session_id > 0 && in_array($new_status, ['Open', 'Closed'], true)) {
                // UPDATE: change the session status
                $stmt = $pdo->prepare('UPDATE attendance_sessions SET status = ? WHERE session_id = ?');
                $stmt->execute([$new_status, $session_id]);
                flash('success', 'Session is now ' . $new_status . '.');
            } else {
                flash('error', 'Invalid session or status.');
            }

        } elseif ($action === 'add_student') {
            // ----- Add a new student -----
            $student_id = trim($_POST['student_id'] ?? '');
            $full_name  = trim($_POST['full_name'] ?? '');
            $section    = trim($_POST['section'] ?? '');
            $status     = $_POST['status'] ?? 'Active';

            if ($student_id === '' || $full_name === '' || $section === '') {
                flash('error', 'Please fill in all student fields.');
            } elseif (!preg_match('/^\d{4}-\d{4}$/', $student_id)) {
                flash('error', 'Student ID must look like 2024-0001.');
            } elseif (!in_array($status, ['Active', 'Dropped', 'Inactive'], true)) {
                flash('error', 'Invalid student status.');
            } else {
                // INSERT: add the student (no login account is linked)
                $stmt = $pdo->prepare('INSERT INTO students (student_id, full_name, section, status) VALUES (?, ?, ?, ?)');
                $stmt->execute([$student_id, $full_name, $section, $status]);
                flash('success', 'Student added.');
            }

        } elseif ($action === 'update_student') {
            // ----- Change a student's status -----
            $student_id = trim($_POST['student_id'] ?? '');
            $status     = $_POST['status'] ?? '';

            if ($student_id !== '' && in_array($status, ['Active', 'Dropped', 'Inactive'], true)) {
                // UPDATE: change the student's status
                $stmt = $pdo->prepare('UPDATE students SET status = ? WHERE student_id = ?');
                $stmt->execute([$status, $student_id]);
                flash('success', 'Student status updated.');
            } else {
                flash('error', 'Invalid student or status.');
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            flash('error', 'That Student ID already exists.'); // PRIMARY KEY duplicate
        } else {
            flash('error', 'Database error: ' . $e->getMessage());
        }
    }

    header('Location: configure.php');
    exit;
}

// ---------- LOAD DATA ----------
$sessions = $students = [];
try {
    // SELECT: all sessions, newest first
    $stmt = $pdo->prepare('SELECT session_id, subject_name, session_date, start_time, end_time, status
                           FROM attendance_sessions ORDER BY session_date DESC, start_time DESC');
    $stmt->execute();
    $sessions = $stmt->fetchAll();

    // SELECT: all students
    $stmt = $pdo->prepare('SELECT student_id, full_name, section, status FROM students ORDER BY full_name');
    $stmt->execute();
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    flash('error', 'Could not load data: ' . $e->getMessage());
}

$student_statuses = ['Active', 'Dropped', 'Inactive'];
$page_title = 'Configuration';
include 'header.php';
?>

<h1>Attendance Configuration</h1>

<!-- ============ SECTION A: SESSION MANAGEMENT ============ -->
<div class="card">
    <h2>Session Management</h2>

    <form method="post" action="configure.php" class="inline-form">
        <input type="hidden" name="action" value="create_session">
        <div class="grow"><label>Subject</label><input type="text" name="subject_name" maxlength="100" placeholder="e.g. Information Management"></div>
        <div><label>Date</label><input type="date" name="session_date" value="<?= e(date('Y-m-d')) ?>"></div>
        <div><label>Start</label><input type="time" name="start_time" value="08:00"></div>
        <div><label>End</label><input type="time" name="end_time" value="10:00"></div>
        <button type="submit" class="btn">Create Session</button>
    </form>

    <div class="table-wrap">
    <table>
        <tr><th>Subject</th><th>Date</th><th>Time</th><th>Status</th><th>Action</th></tr>
        <?php foreach ($sessions as $s): ?>
            <?php $next = ($s['status'] === 'Open') ? 'Closed' : 'Open'; ?>
            <tr>
                <td><?= e($s['subject_name']) ?></td>
                <td><?= e($s['session_date']) ?></td>
                <td><?= e(substr($s['start_time'], 0, 5)) ?> - <?= e(substr($s['end_time'], 0, 5)) ?></td>
                <td><span class="badge badge-<?= e(strtolower($s['status'])) ?>"><?= e($s['status']) ?></span></td>
                <td>
                    <form method="post" action="configure.php">
                        <input type="hidden" name="action" value="toggle_session">
                        <input type="hidden" name="session_id" value="<?= e($s['session_id']) ?>">
                        <input type="hidden" name="new_status" value="<?= e($next) ?>">
                        <button type="submit" class="btn btn-small <?= $next === 'Closed' ? 'btn-danger' : '' ?>">
                            <?= $next === 'Closed' ? 'Close Session' : 'Reopen Session' ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
</div>

<!-- ============ SECTION B: STUDENT STATUS CONFIGURATION ============ -->
<div class="card">
    <h2>Student Status Configuration</h2>

    <form method="post" action="configure.php" class="inline-form">
        <input type="hidden" name="action" value="add_student">
        <div><label>Student ID</label><input type="text" name="student_id" placeholder="2024-0011" maxlength="20"></div>
        <div class="grow"><label>Full Name</label><input type="text" name="full_name" maxlength="100"></div>
        <div><label>Section</label><input type="text" name="section" placeholder="BSIT 2A" maxlength="30"></div>
        <div>
            <label>Status</label>
            <select name="status">
                <?php foreach ($student_statuses as $st): ?><option><?= e($st) ?></option><?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn">Add Student</button>
    </form>

    <div class="table-wrap">
    <table>
        <tr><th>Student ID</th><th>Name</th><th>Section</th><th>Status</th><th>Change Status</th></tr>
        <?php foreach ($students as $s): ?>
            <tr>
                <td><?= e($s['student_id']) ?></td>
                <td><?= e($s['full_name']) ?></td>
                <td><?= e($s['section']) ?></td>
                <td><span class="badge badge-<?= e(strtolower($s['status'])) ?>"><?= e($s['status']) ?></span></td>
                <td>
                    <form method="post" action="configure.php" class="actions">
                        <input type="hidden" name="action" value="update_student">
                        <input type="hidden" name="student_id" value="<?= e($s['student_id']) ?>">
                        <select name="status">
                            <?php foreach ($student_statuses as $st): ?>
                                <option <?= $s['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-small">Update</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
</div>

<?php include 'footer.php'; ?>
