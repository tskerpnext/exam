<?php
require_once __DIR__ . '/lib.php';
require_grader_session_json();
header('Content-Type: application/json');

$config = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
$users  = json_decode(file_get_contents(__DIR__ . '/user.json'), true);
$base   = get_answer_base();

$studentId = strtoupper(trim($_POST['student_id'] ?? ''));
$q         = trim($_POST['q'] ?? '');
$score     = trim($_POST['score'] ?? '');
$comment   = trim($_POST['comment'] ?? '');

if (!isset($users[$studentId])) {
    echo json_encode(['success' => false, 'message' => '考生不存在']);
    exit;
}

$parsed = parse_question_key($q);
if (!$parsed) {
    echo json_encode(['success' => false, 'message' => '題號格式錯誤']);
    exit;
}

if ($score !== '' && (!is_numeric($score) || (int)$score < 0)) {
    echo json_encode(['success' => false, 'message' => '分數需為 0 以上的整數']);
    exit;
}

$folderName = $studentId . '_' . $users[$studentId]['NAME'];
$folderPath = $base . DIRECTORY_SEPARATOR . $folderName;

$grades = get_grades($folderPath);
if (!isset($grades['questions'])) $grades['questions'] = [];

$grades['questions'][$q] = [
    'score'       => $score === '' ? null : (int)$score,
    'comment'     => $comment,
    'graded_at'   => date('Y-m-d H:i:s'),
    'grader_id'   => $_SESSION['grader_id']   ?? '',
    'grader_name' => $_SESSION['grader_name'] ?? '',
];

save_grades($folderPath, $grades);
write_log($folderPath, 'GRADE', $q, 'score=' . ($score === '' ? 'null' : $score));

$total = calc_total_score($grades);
echo json_encode(['success' => true, 'time' => date('Y-m-d H:i:s'), 'total' => $total]);
