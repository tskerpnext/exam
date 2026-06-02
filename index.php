<?php
require_once __DIR__ . '/lib.php';
start_session();

if (isset($_SESSION['id'])) {
    header('Location: exam.php');
    exit;
}

$config = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = strtoupper(trim($_POST['employee_id'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    if (empty($id)) {
        $error = '請輸入員工編號。';
    } elseif (empty($password)) {
        $error = '請輸入密碼（生日八碼）。';
    } else {
        $users = json_decode(file_get_contents(__DIR__ . '/user.json'), true);

        if (isset($users[$id])) {
            $user = $users[$id];

            if ($password !== ($user['BIRTH'] ?? '')) {
                $error = '密碼錯誤，請輸入生日八碼（格式：yyyymmdd）。';
            } else {
                $folderName = $id . '_' . $user['NAME'];
                $result = ensure_user_folder($folderName);
                if ($result !== true) {
                    $error = $result;
                } else {
                    $_SESSION['id']     = $id;
                    $_SESSION['name']   = $user['NAME'];
                    $_SESSION['email']  = $user['EMAIL'];
                    $_SESSION['folder'] = $folderName;

                    $fp = get_folder_path();
                    $logAction = is_readonly($fp) ? 'REVIEW_LOGIN' : 'LOGIN';
                    write_log($fp, $logAction, get_client_name(), $id . ' ' . $user['NAME']);

                    header('Location: exam.php');
                    exit;
                }
            }
        } else {
            $error = '找不到員工編號「' . htmlspecialchars($id) . '」，請確認後再試。';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($config['exam_name']) ?> — 登入</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body { background: #e9eef5; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-wrap { width: 100%; max-width: 420px; }
        .exam-header { background: #1a3a6b; color: #fff; padding: 28px 24px 20px; border-radius: 10px 10px 0 0; text-align: center; }
        .exam-header h4 { font-weight: 700; letter-spacing: .02em; }
        .card { border: none; border-radius: 0 0 10px 10px; }
    </style>
</head>
<body>
<div class="login-wrap">
    <div class="exam-header">
        <h4 class="mb-1"><?= htmlspecialchars($config['exam_name']) ?></h4>
        <small class="opacity-75">考試代碼：<?= htmlspecialchars($config['exam_code']) ?></small>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h5 class="text-center mb-4 text-secondary">請輸入員工編號進入考場</h5>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label for="employee_id" class="form-label fw-semibold">員工編號</label>
                    <input type="text" id="employee_id" name="employee_id"
                           class="form-control form-control-lg text-center text-uppercase"
                           placeholder="例：B0091"
                           value="<?= htmlspecialchars($_POST['employee_id'] ?? '') ?>"
                           autofocus>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">密碼</label>
                    <input type="password" id="password" name="password"
                           class="form-control form-control-lg text-center"
                           placeholder="請輸入西元年生日八碼">
                    <div class="form-text text-center text-muted">密碼為西元年生日八碼：（例：19900115）</div>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">進入考場</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
