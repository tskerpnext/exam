<?php
require_once __DIR__ . '/lib.php';
require_session_redirect();

$folderPath = get_folder_path();
$q = trim($_GET['q'] ?? '');

$parsed = parse_question_key($q);
if (!$parsed) die('無效的題號');

[$main, $sub] = $parsed;
$file = find_answer_file($folderPath, $main, $sub);

if (!$file || !is_file($file)) {
    die('檔案不存在，請先上傳或作答。');
}

$filename = basename($file);
$ext      = strtolower(pathinfo($file, PATHINFO_EXTENSION));

$mimeMap = [
    'txt'  => 'text/plain',
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt'  => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'odt'  => 'application/vnd.oasis.opendocument.text',
    'ods'  => 'application/vnd.oasis.opendocument.spreadsheet',
    'odp'  => 'application/vnd.oasis.opendocument.presentation',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif'  => 'image/gif',
    'zip'  => 'application/zip',
    'rar'  => 'application/x-rar-compressed',
];

$mime = $mimeMap[$ext] ?? 'application/octet-stream';

write_log($folderPath, 'DOWNLOAD', $filename, $q);

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: no-cache, no-store');
readfile($file);
