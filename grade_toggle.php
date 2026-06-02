<?php
require_once __DIR__ . '/lib.php';
require_grader_session_json();
header('Content-Type: application/json');

$users = json_decode(file_get_contents(__DIR__ . '/user.json'), true);
$base  = get_answer_base();

$studentId = strtoupper(trim($_POST['student_id'] ?? ''));
$readonly  = filter_var($_POST['readonly'] ?? false, FILTER_VALIDATE_BOOLEAN);

if (!isset($users[$studentId])) {
    echo json_encode(['success' => false, 'message' => '考生不存在']);
    exit;
}

$folderName = $studentId . '_' . $users[$studentId]['NAME'];
$folderPath = $base . DIRECTORY_SEPARATOR . $folderName;

$grades = get_grades($folderPath);
$grades['readonly'] = $readonly;
if ($readonly) {
    $grades['readonly_at']        = date('Y-m-d H:i:s');
    $grades['locked_by']          = $_SESSION['grader_id']   ?? '';
    $grades['locked_by_name']     = $_SESSION['grader_name'] ?? '';
} else {
    $grades['readonly_reopened_at'] = date('Y-m-d H:i:s');
}

save_grades($folderPath, $grades);
write_log($folderPath, $readonly ? 'LOCK' : 'UNLOCK', 'grades.json', $studentId);

echo json_encode(['success' => true, 'readonly' => $readonly]);
