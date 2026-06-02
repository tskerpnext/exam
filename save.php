<?php
require_once __DIR__ . '/lib.php';
require_session_json();
header('Content-Type: application/json');

$config     = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
$folderPath = get_folder_path();

$q    = trim($_POST['q'] ?? '');
$text = $_POST['text'] ?? '';

$parsed = parse_question_key($q);
if (!$parsed) {
    echo json_encode(['success' => false, 'message' => '題號格式錯誤']);
    exit;
}
[$main, $sub] = $parsed;

$subConfig = validate_question($config, $main, $sub);
if (!$subConfig || $subConfig['type'] !== 'text') {
    echo json_encode(['success' => false, 'message' => '題號不存在或非文字作答題']);
    exit;
}

if (is_readonly($folderPath)) {
    echo json_encode(['success' => false, 'message' => '您的作答已鎖定，無法繼續提交答案。']);
    exit;
}

// 刪除同題號舊檔
foreach (glob($folderPath . '/' . $main . '-' . $sub . '.*') ?: [] as $f) {
    if (pathinfo($f, PATHINFO_EXTENSION) !== 'log') unlink($f);
}

$filename = $main . '-' . $sub . '.txt';
file_put_contents($folderPath . '/' . $filename, $text);

write_log($folderPath, 'ANSWER', $filename, $q);

echo json_encode(['success' => true, 'time' => date('Y-m-d H:i:s')]);
