<?php
// records.php - Module 3: Attendance Record Module
// Search / Filter / Sort for everyone; Add / Edit / Delete for instructors.
// Students only see their own records.
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$is_instructor  = ($_SESSION['role'] === 'instructor');
$valid_statuses = ['Present', 'Late', 'Absent', 'Excused'];

// ---------- HANDLE FORM ACTIONS (Add / Update / Delete) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Only instructors may change records
    if (!$is_instructor) {
        flash('error', 'Only instructors can change attendance records.');
        header('Location: records.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            // ----- ADD a manual record -----
            $session_id = (int)($_POST['session_id'] ?? 0);
            $student_id = trim($_POST['student_id'] ?? '');
            $status     = $_POST['status'] ?? '';
            $remarks    = trim($_POST['remarks'] ?? '');

            if ($session_id <= 0 || $student_id === '') {
                flash('error', 'Please choose a session and a student.');
            } elseif (!in_array($status, $valid_statuses, true)) {
                flash('error', 'Please choose a valid status.');
            } else {
                // Only Present/Late have a check-in time
                $check_in = in_array($status, ['Present', 'Late'], true) ? date('Y-m-d H:i:s') : null;

                // INSERT: add the new attendance record
                $stmt = $pdo->prepare(
                    'INSERT INTO attendance_records (session_id, student_id, status, check_in_time, remarks)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$session_id, $student_id, $status, $check_in, $remarks !== '' ? $remarks : null]);
                flash('success', 'Attendance record added.');
            }

        } elseif ($action === 'update') {
            // ----- EDIT status and remarks -----
            $record_id = (int)($_POST['record_id'] ?? 0);
            $status    = $_POST['status'] ?? '';
            $remarks   = trim($_POST['remarks'] ?? '');

            if ($record_id <= 0 || !in_array($status, $valid_statuses, true)) {
                flash('error', 'Invalid record or status.');
            } else {
                // UPDATE: change the status and remarks of one record
                $stmt = $pdo->prepare('UPDATE attendance_records SET status = ?, remarks = ? WHERE record_id = ?');
                $stmt->execute([$status, $remarks !== '' ? $remarks : null, $record_id]);
                flash('success', 'Attendance record updated.');
            }

        } elseif ($action === 'delete') {
            // ----- DELETE a record -----
            $record_id = (int)($_POST['record_id'] ?? 0);

            // DELETE: remove one record by its primary key
            $stmt = $pdo->prepare('DELETE FROM attendance_records WHERE record_id = ?');
            $stmt->execute([$record_id]);
            flash('success', 'Attendance record deleted.');
        }
    } catch (PDOException $e) {
        // 23000 = UNIQUE constraint violation (student already has a record for that session)
        if ($e->getCode() === '23000') {
            flash('error', 'That student already has a record for this session.');
        } else {
            flash('error', 'Database error: ' . $e->getMessage());
        }
    }

    header('Location: records.php'); // redirect so refreshing doesn't resubmit the form
    exit;
}

// ---------- READ SEARCH / FILTER / SORT INPUTS ----------
$search         = trim($_GET['search'] ?? '');
$filter_session = (int)($_GET['session_id'] ?? 0);
$filter_status  = $_GET['status'] ?? '';
$sort           = $_GET['sort'] ?? 'date';

// Whitelist of allowed ORDER BY options (never put raw user input into ORDER BY)
$sort_options = [
    'date'    => 's.session_date DESC, s.start_time DESC',
    'name'    => 'st.full_name ASC',
    'checkin' => 'r.check_in_time DESC',
];
if (!isset($sort_options[$sort])) {
    $sort = 'date';
}

// Build the WHERE clause step by step
$where  = [];
$params = [];

if (!$is_instructor) {
    // Students only see their own records
    $where[]        = 'r.student_id = :own_id';
    $params[':own_id'] = $_SESSION['student_id'] ?? '';
}
if ($search !== '') {
    // Search by Student ID or Student Name
    $where[]       = '(st.student_id LIKE :s1 OR st.full_name LIKE :s2)';
    $params[':s1'] = '%' . $search . '%';
    $params[':s2'] = '%' . $search . '%';
}
if ($filter_session > 0) {
    $where[]            = 'r.session_id = :sess';
    $params[':sess']    = $filter_session;
}
if (in_array($filter_status, $valid_statuses, true)) {
    $where[]            = 'r.status = :stat';
    $params[':stat']    = $filter_status;
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$records = $sessions = $students = [];
$edit_record = null;

try {
    // SELECT + JOIN - attendance records with student and session details
    $sql = "SELECT r.record_id, r.status, r.check_in_time, r.remarks,
                   st.student_id, st.full_name, st.section,
                   s.subject_name, s.session_date
            FROM attendance_records r
            JOIN students st ON r.student_id = st.student_id
            JOIN attendance_sessions s ON r.session_id = s.session_id
            $where_sql
            ORDER BY " . $sort_options[$sort];
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    // SELECT - sessions for the filter dropdown and the add form
    $stmt = $pdo->prepare('SELECT session_id, subject_name, session_date FROM attendance_sessions ORDER BY session_date DESC, start_time DESC');
    $stmt->execute();
    $sessions = $stmt->fetchAll();

    if ($is_instructor) {
        // SELECT - students for the add-record dropdown
        $stmt = $pdo->prepare("SELECT student_id, full_name FROM students WHERE status = 'Active' ORDER BY full_name");
        $stmt->execute();
        $students = $stmt->fetchAll();

        // If ?edit=ID is in the URL, SELECT that record to fill the edit form
        $edit_id = (int)($_GET['edit'] ?? 0);
        if ($edit_id > 0) {
            $stmt = $pdo->prepare(
                'SELECT r.record_id, r.status, r.remarks, st.full_name, s.subject_name, s.session_date
                 FROM attendance_records r
                 JOIN students st ON r.student_id = st.student_id
                 JOIN attendance_sessions s ON r.session_id = s.session_id
                 WHERE r.record_id = ?'
            );
            $stmt->execute([$edit_id]);
            $edit_record = $stmt->fetch();
        }
    }
} catch (PDOException $e) {
    flash('error', 'Could not load records: ' . $e->getMessage());
}

$page_title = 'Attendance Records';
include 'header.php';
?>

<h1><?= $is_instructor ? 'Attendance Records' : 'My Attendance Records' ?></h1>

<?php if ($edit_record): ?>
<!-- EDIT FORM (appears when you click Edit) -->
<div class="card">
    <h2>Edit Record</h2>
    <p class="muted"><?= e($edit_record['full_name']) ?> &mdash; <?= e($edit_record['subject_name']) ?> (<?= e($edit_record['session_date']) ?>)</p>
    <form method="post" action="records.php" class="inline-form">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="record_id" value="<?= e($edit_record['record_id']) ?>">
        <div>
            <label>Status</label>
            <select name="status">
                <?php foreach ($valid_statuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $edit_record['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grow">
            <label>Remarks</label>
            <input type="text" name="remarks" maxlength="255" value="<?= e($edit_record['remarks']) ?>">
        </div>
        <button type="submit" class="btn">Save</button>
        <a href="records.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?php endif; ?>

<?php if ($is_instructor): ?>
<!-- ADD FORM (collapsed by default) -->
<details class="card">
    <summary><strong>+ Add Manual Record</strong></summary>
    <form method="post" action="records.php" class="inline-form">
        <input type="hidden" name="action" value="add">
        <div>
            <label>Session</label>
            <select name="session_id">
                <?php foreach ($sessions as $s): ?>
                    <option value="<?= e($s['session_id']) ?>"><?= e($s['subject_name']) ?> (<?= e($s['session_date']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Student</label>
            <select name="student_id">
                <?php foreach ($students as $st): ?>
                    <option value="<?= e($st['student_id']) ?>"><?= e($st['student_id']) ?> - <?= e($st['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Status</label>
            <select name="status">
                <?php foreach ($valid_statuses as $st): ?>
                    <option value="<?= e($st) ?>"><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grow">
            <label>Remarks</label>
            <input type="text" name="remarks" maxlength="255">
        </div>
        <button type="submit" class="btn">Add Record</button>
    </form>
</details>
<?php endif; ?>

<!-- SEARCH / FILTER / SORT FORM (uses GET so the URL can be shared) -->
<div class="card">
    <form method="get" action="records.php" class="inline-form">
        <?php if ($is_instructor): ?>
        <div class="grow">
            <label>Search</label>
            <input type="text" name="search" placeholder="Student ID or name" value="<?= e($search) ?>">
        </div>
        <?php endif; ?>
        <div>
            <label>Session</label>
            <select name="session_id">
                <option value="0">All sessions</option>
                <?php foreach ($sessions as $s): ?>
                    <option value="<?= e($s['session_id']) ?>" <?= $filter_session === (int)$s['session_id'] ? 'selected' : '' ?>>
                        <?= e($s['subject_name']) ?> (<?= e($s['session_date']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Status</label>
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach ($valid_statuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $filter_status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Sort by</label>
            <select name="sort">
                <option value="date"    <?= $sort === 'date'    ? 'selected' : '' ?>>Date (newest)</option>
                <option value="name"    <?= $sort === 'name'    ? 'selected' : '' ?>>Student Name</option>
                <option value="checkin" <?= $sort === 'checkin' ? 'selected' : '' ?>>Check-in Time</option>
            </select>
        </div>
        <button type="submit" class="btn">Apply</button>
        <a href="records.php" class="btn btn-secondary">Reset</a>
    </form>
</div>

<!-- RECORDS TABLE -->
<div class="card">
    <p class="muted"><?= count($records) ?> record(s) found</p>
    <div class="table-wrap">
    <table>
        <tr>
            <th>Date</th><th>Subject</th><th>Student ID</th><th>Name</th><th>Section</th>
            <th>Status</th><th>Check-in</th><th>Remarks</th>
            <?php if ($is_instructor): ?><th>Actions</th><?php endif; ?>
        </tr>
        <?php if (!$records): ?>
            <tr><td colspan="9" class="center muted">No records match your search.</td></tr>
        <?php endif; ?>
        <?php foreach ($records as $r): ?>
            <tr>
                <td><?= e($r['session_date']) ?></td>
                <td><?= e($r['subject_name']) ?></td>
                <td><?= e($r['student_id']) ?></td>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e($r['section']) ?></td>
                <td><span class="badge badge-<?= e(strtolower($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td><?= $r['check_in_time'] ? e(date('h:i A', strtotime($r['check_in_time']))) : '&mdash;' ?></td>
                <td><?= e($r['remarks']) ?></td>
                <?php if ($is_instructor): ?>
                <td class="actions">
                    <a class="btn btn-small" href="records.php?edit=<?= e($r['record_id']) ?>">Edit</a>
                    <form method="post" action="records.php" onsubmit="return confirm('Delete this record?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="record_id" value="<?= e($r['record_id']) ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
</div>

<?php include 'footer.php'; ?>
