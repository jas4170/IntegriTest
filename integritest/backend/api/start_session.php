<?php
require_once '../config/db.php';
enableCors();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$exam_code = strtoupper(trim($data['exam_code'] ?? ''));
$student_name = trim($data['student_name'] ?? '');
$student_number = trim($data['student_number'] ?? '');

if (!$exam_code || !$student_name || !$student_number) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, exam_title, long_question_threshold FROM exams WHERE exam_code = ?");
$stmt->execute([$exam_code]);
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exam) {
    echo json_encode(['success' => false, 'message' => 'Invalid Exam Code.']);
    exit;
}

$token = bin2hex(random_bytes(32));

$stmt = $pdo->prepare("INSERT INTO exam_sessions (exam_id, student_name, student_number, session_token) VALUES (?, ?, ?, ?)");
$stmt->execute([$exam['id'], $student_name, $student_number, $token]);

echo json_encode([
    'success' => true,
    'session_id' => (int)$pdo->lastInsertId(),
    'token' => $token,
    'exam_title' => $exam['exam_title'],
    'threshold' => (int)$exam['long_question_threshold']
]);
?>