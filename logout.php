<?php
require_once __DIR__ . '/lib.php';
start_session();

if (isset($_SESSION['id'], $_SESSION['folder'])) {
    write_log(get_folder_path(), 'LOGOUT', get_client_name(), $_SESSION['id'] . ' ' . $_SESSION['name']);
}

session_destroy();
header('Location: index.php');
exit;
