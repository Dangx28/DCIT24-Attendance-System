<?php
// dashboard.php - Overview page with summary counts from MySQL
require 'db.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$is_instructor = ($_SESSION['role'] === 'instructor');
$today = date('Y-m-d');
$total_students = 0;
$open_sessions  = 0;
$today_counts   = ['Present' => 0, 'Late' => 0, 'Absent' => 0];
$open_list      = [];
$my_counts      = [];

try {
    // SELECT: count students whose status is Active
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE status = 'Active'");
    $stmt->execute();
    $total_students = $stmt->fetchColumn();

    // SELECT: count sessions that are currently Open
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance_sessions WHERE status = 'Open'");
    $stmt->execute();
    $open_sessions = $stmt->fetchColumn();

    // SELECT + JOIN + GROUP BY: how many Present/Late/Absent records belong to today's sessions
    $stmt = $pdo->prepare(
        'SELECT r.status, COUNT(*) AS total
         FROM attendance_records r
         JOIN attendance_sessions s ON r.session_id = s.session_id
         WHERE s.session_date = ?
         GROUP BY r.status'
    );
    $stmt->execute([$today]);
    foreach ($stmt->fetchAll() as $row) {
        if (isset($today_counts[$row['status']])) {
            $today_counts[$row['status']] = $row['total'];
        }
    }

    // SELECT: list of Open sessions (for the quick-links table)
    $stmt = $pdo->prepare(
        "SELECT subject_name, session_date, start_time, end_time
         FROM attendance_sessions WHERE status = 'Open'
         ORDER BY session_date DESC, start_time DESC"
    );
    $stmt->execute();
    $open_list = $stmt->fetchAll();

    // For students only: SELECT their own attendance totals by status
    if (!$is_instructor && !empty($_SESSION['student_id'])) {
        $stmt = $pdo->prepare(
            'SELECT status, COUNT(*) AS total FROM attendance_records
             WHERE student_id = ? GROUP BY status'
        );
        $stmt->execute([$_SESSION['student_id']]);
        $my_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // ['Present' => 3, ...]
    }
} catch (PDOException $e) {
    flash('error', 'Could not load dashboard data: ' . $e->getMessage());
}

$page_title = 'Dashboard';
include 'header.php';
?>

<h1>Dashboard</h1>
<p class="muted">Welcome, <?= e($_SESSION['full_name']) ?>. Here is the attendance summary for today.</p>

<!-- Summary cards -->
<div class="cards">
    <div class="stat">
        <div><span class="num"><?= e($total_students) ?></span><span class="label">Active Students</span></div>
    </div>
    <div class="stat">
        <div><span class="num"><?= e($open_sessions) ?></span><span class="label">Open Sessions</span></div>
    </div>
    <div class="stat present">
        <div><span class="num"><?= e($today_counts['Present']) ?></span><span class="label">Present Today</span></div>
    </div>
    <div class="stat late">
        <div><span class="num"><?= e($today_counts['Late']) ?></span><span class="label">Late Today</span></div>
    </div>
    <div class="stat absent">
        <div><span class="num"><?= e($today_counts['Absent']) ?></span><span class="label">Absent Today</span></div>
    </div>
</div>

<?php if (!$is_instructor): ?>
<div class="card">
    <h2>My Attendance Summary</h2>
    <?php if ($my_counts): ?>
        <p>
            <?php foreach ($my_counts as $status => $total): ?>
                <span class="badge badge-<?= e(strtolower($status)) ?>"><?= e($status) ?>: <?= e($total) ?></span>
            <?php endforeach; ?>
        </p>
    <?php else: ?>
        <p class="muted">No attendance records yet.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Quick navigation -->
<div class="card">
    <h2>Quick Links</h2>
    <p>
        <a class="btn" href="checkin.php">Attendance Check-in</a>
        <a class="btn btn-secondary" href="records.php"><?= $is_instructor ? 'Attendance Records' : 'My Records' ?></a>
        <?php if ($is_instructor): ?>
            <a class="btn btn-secondary" href="configure.php">Configuration</a>
        <?php endif; ?>
    </p>
</div>

<div class="card">
    <h2>Open Sessions</h2>
    <?php if ($open_list): ?>
        <div class="table-wrap">
        <table>
            <tr><th>Subject</th><th>Date</th><th>Time</th></tr>
            <?php foreach ($open_list as $s): ?>
                <tr>
                    <td><?= e($s['subject_name']) ?></td>
                    <td><?= e($s['session_date']) ?></td>
                    <td><?= e(substr($s['start_time'], 0, 5)) ?> - <?= e(substr($s['end_time'], 0, 5)) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        </div>
    <?php else: ?>
        <p class="muted">No open sessions right now.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
