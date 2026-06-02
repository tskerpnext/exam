<?php
require_once __DIR__ . '/lib.php';
require_session_json();
if (!is_readonly(get_folder_path())) {
    write_log(get_folder_path(), 'PING', '-', '-');
}
echo json_encode(['ok' => true]);
