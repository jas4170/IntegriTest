<?php
require_once '../config/db.php';
enableCors();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$session_id = (int)($data['session_id'] ?? 0);
$token      = (string)($data['token'] ?? '');

if (!$session_id || !$token) {
    echo json_encode(['success' => false]); exit;
}

$stmt = $pdo->prepare("UPDATE exam_sessions SET ended_at = NOW() WHERE id = ? AND session_token = ? AND ended_at IS NULL");
$stmt->execute([$session_id, $token]);

echo json_encode(['success' => true]);