<?php
session_start();
require_once 'config/db.php';

header("Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none'");

if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['teacher_id'];

// Create new exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_exam'])) {
    $title = trim($_POST['exam_title']);
    $section = trim($_POST['class_section']);
    $threshold = (int)$_POST['threshold'];
    $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));

    $stmt = $pdo->prepare("INSERT INTO exams (teacher_id, exam_code, exam_title, class_section, long_question_threshold) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$teacher_id, $code, $title, $section, $threshold]);
    header("Location: dashboard.php");
    exit;
}

// Fetch teacher's exams
$stmt = $pdo->prepare("SELECT * FROM exams WHERE teacher_id = ? ORDER BY created_at DESC");
$stmt->execute([$teacher_id]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selected_exam_id = (int)($_GET['exam_id'] ?? ($exams[0]['id'] ?? 0));
$sessions = [];

if ($selected_exam_id) {
    $stmt = $pdo->prepare("
        SELECT es.* FROM exam_sessions es
        JOIN exams e ON es.exam_id = e.id
        WHERE es.exam_id = ? AND e.teacher_id = ?
        ORDER BY es.copy_attempts DESC, es.tab_switches DESC
    ");
    $stmt->execute([$selected_exam_id, $teacher_id]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>IntegriTest Dashboard</title>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body>
    <div class="header">
        <h1>IntegriTest Teacher Dashboard</h1>
        <div>
            Welcome, <strong><?= htmlspecialchars($_SESSION['teacher_name']) ?></strong> | 
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="card">
        <h3>Create New Exam</h3>
        <form method="POST" style="display:flex; gap:10px; flex-wrap:wrap;">
            <input type="text" name="exam_title" placeholder="Exam Title (e.g., Midterm)" required>
            <input type="text" name="class_section" placeholder="Class / Section (e.g., BSCS 3A)" required>
            <input type="number" name="threshold" value="60" min="10" title="Seconds before flagging slow question" required>
            <button type="submit" name="create_exam" style="background:#2563eb;color:#fff;border:none;padding:8px 15px;">Generate Exam Code</button>
        </form>
    </div>

    <div class="card">
        <h3>Your Classes & Exams</h3>
        <form method="GET">
            <select name="exam_id" id="examSelect" style="padding:8px; min-width:300px;">
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= $ex['id'] ?>" <?= $ex['id'] == $selected_exam_id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ex['class_section'] . ' - ' . $ex['exam_title'] . ' (Code: ' . $ex['exam_code'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="button" id="refreshBtn">Refresh Data</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Student ID</th>
                    <th>Time Started</th>
                    <th>Time Finished</th>
                    <th>Tab Switches</th>
                    <th>Time Lost Focus</th>
                    <th>Copy Attempts</th>
                    <th>Status</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $s): 
                    $mins = floor($s['unfocused_seconds'] / 60);
                    $secs = $s['unfocused_seconds'] % 60;
                    $riskScore = ($s['tab_switches'] * 2)
                                + ($s['copy_attempts'] * 5)
                                + ($s['new_tabs_opened'] * 3)
                                + floor($s['unfocused_seconds'] / 30);

                    if ($riskScore >= 10) {
                        $statusLabel = 'Likely Dishonest Behavior';
                        $statusClass = 'badge-high';
                    } elseif ($riskScore >= 4) {
                        $statusLabel = 'Possible Dishonest Behavior';
                        $statusClass = 'badge-review';
                    } else {
                        $statusLabel = 'No Signs of Dishonesty';
                        $statusClass = 'badge-ok';
                    }
                    $started = date('M j, g:i A', strtotime($s['started_at']));
                    $finished = $s['ended_at'] ? date('M j, g:i A', strtotime($s['ended_at'])) : null;
                ?>
                <tr>
                    <td><?= htmlspecialchars($s['student_name']) ?></td>
                    <td><?= htmlspecialchars($s['student_number']) ?></td>
                    <td><?= htmlspecialchars($started) ?></td>
                    <td>
                        <?php if ($finished): ?>
                            <?= htmlspecialchars($finished) ?>
                        <?php else: ?>
                            <span class="badge-progress">In Progress</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $s['tab_switches'] ?></td>
                    <td><?= "{$mins}m {$secs}s" ?></td>
                    <td><?= $s['copy_attempts'] ?></td>
                    <td><span class="<?= $statusClass ?>"><?= $statusLabel ?></span></td>
                    <td><button class="inspect-btn" data-session-id="<?= $s['id'] ?>">Inspect Logs</button></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="logModal">
        <h3>Detailed Behavior Logs</h3>
        <div id="logContent">Loading...</div>
        <br><button id="closeModalBtn">Close</button>
    </div>

    <script src="assets/dashboard.js"></script>
</body>
</html>