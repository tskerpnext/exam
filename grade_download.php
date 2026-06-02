<?php
require_once __DIR__ . '/lib.php';
require_grader_session_redirect();

$users = json_decode(file_get_contents(__DIR__ . '/user.json'), true);
$base  = get_answer_base();

$studentId = strtoupper(trim($_GET['id'] ?? ''));
$q         = trim($_GET['q'] ?? '');

if (!isset($users[$studentId])) die('考生不存在');

$parsed = parse_question_key($q);
if (!$parsed) die('無效的題號');

[$main, $sub] = $parsed;
$folderName = $studentId . '_' . $users[$studentId]['NAME'];
$folderPath = $base . DIRECTORY_SEPARATOR . $folderName;
$file = find_answer_file($folderPath, $main, $sub);

if (!$file || !is_file($file)) die('檔案不存在');

$filename = basename($file);
$ext      = strtolower(pathinfo($file, PATHINFO_EXTENSION));

$mimeMap = [
    'txt'  => 'text/plain; charset=utf-8',
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif'  => 'image/gif',
    'bmp'  => 'image/bmp',
    'webp' => 'image/webp',
    'py'   => 'text/plain; charset=utf-8',
    'zip'  => 'application/zip',
    'rar'  => 'application/x-rar-compressed',
];

$mime   = $mimeMap[$ext] ?? 'application/octet-stream';
$inline = in_array($ext, ['jpg','jpeg','png','gif','bmp','webp','pdf','txt','py']);

header('Content-Type: ' . $mime);
if ($inline) {
    header('Content-Disposition: inline; filename="' . rawurlencode($filename) . '"');
} else {
    header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
}
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, max-age=300');
readfile($file);
