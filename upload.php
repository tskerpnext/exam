<?php
require_once __DIR__ . '/lib.php';
require_session_json();
header('Content-Type: application/json');

$config     = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
$folderPath = get_folder_path();
$maxBytes   = ($config['max_file_size_mb'] ?? 10) * 1024 * 1024;

$q = trim($_POST['q'] ?? '');

$parsed = parse_question_key($q);
if (!$parsed) {
    echo json_encode(['success' => false, 'message' => '題號格式錯誤']);
    exit;
}
[$main, $sub] = $parsed;

$subConfig = validate_question($config, $main, $sub);
if (!$subConfig || $subConfig['type'] !== 'file') {
    echo json_encode(['success' => false, 'message' => '題號不存在或非檔案上傳題']);
    exit;
}

if (is_readonly($folderPath)) {
    echo json_encode(['success' => false, 'message' => '您的作答已鎖定，無法繼續上傳檔案。']);
    exit;
}

// 檢查上傳狀態
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $code = $_FILES['file']['error'] ?? -1;
    $msgs = [
        UPLOAD_ERR_INI_SIZE   => '檔案超過 php.ini 限制',
        UPLOAD_ERR_FORM_SIZE  => '檔案超過表單限制',
        UPLOAD_ERR_PARTIAL    => '檔案僅部分上傳',
        UPLOAD_ERR_NO_FILE    => '未選擇檔案',
        UPLOAD_ERR_NO_TMP_DIR => '伺服器暫存目錄遺失',
        UPLOAD_ERR_CANT_WRITE => '伺服器寫入失敗',
    ];
    echo json_encode(['success' => false, 'message' => $msgs[$code] ?? '上傳失敗 (code: ' . $code . ')']);
    exit;
}

$file = $_FILES['file'];

// 檢查檔案大小
if ($file['size'] > $maxBytes) {
    echo json_encode(['success' => false, 'message' => '檔案過大，上限 ' . $config['max_file_size_mb'] . 'MB']);
    exit;
}

// 取得副檔名
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!preg_match('/^[a-z0-9]+$/', $ext)) {
    echo json_encode(['success' => false, 'message' => '無法識別的檔案類型']);
    exit;
}

// 驗證允許的格式
$accept = $subConfig['accept'] ?? '*';
if ($accept !== '*') {
    $allowed = array_map(fn($e) => ltrim(trim($e), '.'), explode(',', $accept));
    if (!in_array($ext, $allowed, true)) {
        echo json_encode(['success' => false, 'message' => '不允許的檔案格式，接受：' . $accept]);
        exit;
    }
}

// 刪除同題號舊檔
foreach (glob($folderPath . '/' . $main . '-' . $sub . '.*') ?: [] as $f) {
    if (pathinfo($f, PATHINFO_EXTENSION) !== 'log') unlink($f);
}

// 儲存新檔
$filename = $main . '-' . $sub . '.' . $ext;
$dest     = $folderPath . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    echo json_encode(['success' => false, 'message' => '伺服器儲存失敗']);
    exit;
}

write_log($folderPath, 'UPLOAD', $filename, $q);

echo json_encode(['success' => true, 'filename' => $filename, 'time' => date('Y-m-d H:i:s')]);
