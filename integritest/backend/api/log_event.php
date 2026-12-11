<?php
require_once '../config/db.php';
enableCors();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$session_id = (int)($data['session_id'] ?? 0);
$token = (string)($data['token'] ?? '');
$event_type = $data['event_type'] ?? '';
$details = mb_substr((string)($data['details'] ?? ''), 0, 500);
$duration = (int)($data['duration_seconds'] ?? 0);

if (!$session_id || !$token || !$event_type) {
    echo json_encode(['success' => false]);
    exit;
}

// Verify this token actually belongs to this session and it hasn't ended
$stmt = $pdo->prepare("SELECT id FROM exam_sessions WHERE id = ? AND session_token = ? AND ended_at IS NULL");
$stmt->execute([$session_id, $token]);
if (!$stmt->fetch()) {
    http_response_code(403);
    echo json_encode(['success' => false]);
    exit;
}

// Insert detailed log
$stmt = $pdo->prepare("INSERT INTO behavior_logs (session_id, event_type, details, duration_seconds) VALUES (?, ?, ?, ?)");
$stmt->execute([$session_id, $event_type, $details, $duration]);

// Update aggregate counters on exam_sessions
if ($event_type === 'TAB_SWITCH') {
    $stmt = $pdo->prepare("UPDATE exam_sessions SET tab_switches = tab_switches + 1, unfocused_seconds = unfocused_seconds + ? WHERE id = ?");
    $stmt->execute([$duration, $session_id]);
} elseif ($event_type === 'NEW_TAB') {
    $stmt = $pdo->prepare("UPDATE exam_sessions SET new_tabs_opened = new_tabs_opened + 1 WHERE id = ?");
    $stmt->execute([$session_id]);
} elseif ($event_type === 'COPY_ATTEMPT') {
    $stmt = $pdo->prepare("UPDATE exam_sessions SET copy_attempts = copy_attempts + 1 WHERE id = ?");
    $stmt->execute([$session_id]);
}

echo json_encode(['success' => true]);
?>