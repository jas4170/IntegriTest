<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['teacher_id'])) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

$session_id = (int)($_GET['session_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT bl.event_type, bl.details, bl.duration_seconds, bl.created_at
    FROM behavior_logs bl
    JOIN exam_sessions es ON bl.session_id = es.id
    JOIN exams e ON es.exam_id = e.id
    WHERE bl.session_id = ? AND e.teacher_id = ?
    ORDER BY bl.created_at DESC
");
$stmt->execute([$session_id, $_SESSION['teacher_id']]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>