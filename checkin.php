<?php
// checkin.php - Module 2: Attendance Check-in Module
// A student types their Student ID while a session is Open to log attendance.
require 'db.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$late_after_minutes = 15;  // checking in more than 15 minutes after start = "Late"
$typed_id = ($_SESSION['role'] === 'student') ? ($_SESSION['student_id'] ?? '') : '';
$open_sessions = [];

try {
    // SELECT - all Open sessions to show in the dropdown
    $stmt = $pdo->prepare(
        "SELECT session_id, subject_name, session_date, start_time
         FROM attendance_sessions WHERE status = 'Open'
         ORDER BY session_date DESC, start_time DESC"
    );
    $stmt->execute();
    $open_sessions = $stmt->fetchAll();
} catch (PDOException $e) {
    flash('error', 'Could not load sessions: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typed_id   = trim($_POST['student_id'] ?? '');
    $session_id = (int)($_POST['session_id'] ?? 0);
    $error = '';

    try {
        // (a) Validate: input is not empty
        if ($typed_id === '') {
            $error = 'Please enter your Student ID.';
        }
        // (c) Validate: a session was selected
        elseif ($session_id <= 0) {
            $error = 'Please select an open session.';
        }
        // Students may only check in themselves (instructors can check in anyone)
        elseif ($_SESSION['role'] === 'student' && $typed_id !== ($_SESSION['student_id'] ?? '')) {
            $error = 'You can only check in using your own Student ID.';
        }

        if ($error === '') {
            // (b) SELECT: does the Student ID exist, and is the student Active?
            $stmt = $pdo->prepare('SELECT full_name, status FROM students WHERE student_id = ?');
            $stmt->execute([$typed_id]);
            $student = $stmt->fetch();

            // (c) SELECT: is the chosen session still Open?
            $stmt = $pdo->prepare("SELECT session_date, start_time FROM attendance_sessions WHERE session_id = ? AND status = 'Open'");
            $stmt->execute([$session_id]);
            $session = $stmt->fetch();

            if (!$student) {
                $error = 'Student ID not found.';
            } elseif ($student['status'] !== 'Active') {
                $error = 'This student is ' . $student['status'] . ' and cannot check in.';
            } elseif (!$session) {
                $error = 'That session is not open.';
            }
        }

        if ($error === '') {
            // (d) SELECT: has this student already checked in for this session?
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND student_id = ?');
            $stmt->execute([$session_id, $typed_id]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'You have already checked in for this session.';
            }
        }

        if ($error === '') {
            // Decide Present or Late by comparing now with the session start time
            $start_ts = strtotime($session['session_date'] . ' ' . $session['start_time']);
            $status   = (time() > $start_ts + $late_after_minutes * 60) ? 'Late' : 'Present';

            // INSERT: save the attendance record
            $stmt = $pdo->prepare(
                'INSERT INTO attendance_records (session_id, student_id, status, check_in_time)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$session_id, $typed_id, $status, date('Y-m-d H:i:s')]);

            flash('success', $student['full_name'] . ' checked in successfully as ' . $status . '.');
            header('Location: checkin.php');
            exit;
        }

        flash('error', $error);

    } catch (PDOException $e) {
        // Error code 23000 = UNIQUE constraint violation (duplicate check-in)
        if ($e->getCode() === '23000') {
            flash('error', 'You have already checked in for this session.');
        } else {
            flash('error', 'Check-in failed: ' . $e->getMessage());
        }
    }
}

$page_title = 'Check-in';
include 'header.php';
?>

<h1>Attendance Check-in</h1>

<div class="card narrow">
    <?php if (!$open_sessions): ?>
        <p class="muted">There is no open session right now. Please wait for your instructor to open one.</p>
    <?php else: ?>
        <form method="post" action="checkin.php">
            <label for="session_id">Open Session</label>
            <select id="session_id" name="session_id">
                <?php foreach ($open_sessions as $s): ?>
                    <option value="<?= e($s['session_id']) ?>">
                        <?= e($s['subject_name']) ?> - <?= e($s['session_date']) ?> <?= e(substr($s['start_time'], 0, 5)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="student_id">Student ID</label>
            <input type="text" id="student_id" name="student_id" placeholder="e.g. 2026-0001" value="<?= e($typed_id) ?>">

            <button type="submit" class="btn btn-block">Check In</button>
        </form>
        <p class="muted small">Checking in more than <?= e($late_after_minutes) ?> minutes after the start time is marked Late.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
