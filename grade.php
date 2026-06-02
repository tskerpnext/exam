<?php
/**
 * grade.php — 批改管理界面
 */
require_once __DIR__ . '/lib.php';
start_session();

$config  = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
$users   = json_decode(file_get_contents(__DIR__ . '/user.json'), true);
$base    = get_answer_base();
$gpwd       = $config['grader_password'] ?? 'grader';
$graderIds  = $config['grader_ids'] ?? [];
$authed     = !empty($_SESSION['grader_authed']);
$graderName = $_SESSION['grader_name'] ?? '';
$pwError    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grader_pw'])) {
    $gid     = strtoupper(trim($_POST['grader_id']    ?? ''));
    $gbirth  = trim($_POST['grader_birth'] ?? '');
    $gpwIn   = trim($_POST['grader_pw']    ?? '');

    if (!in_array($gid, $graderIds, true)) {
        $pwError = '您沒有批改權限，請聯絡管理員。';
    } elseif (!isset($users[$gid]) || $users[$gid]['BIRTH'] !== $gbirth) {
        $pwError = '員工編號或生日八碼錯誤。';
    } elseif ($gpwIn !== $gpwd) {
        $pwError = '批改密碼錯誤。';
    } else {
        $_SESSION['grader_authed'] = true;
        $_SESSION['grader_id']    = $gid;
        $_SESSION['grader_name']  = $users[$gid]['NAME'];
        $authed     = true;
        $graderName = $users[$gid]['NAME'];
    }
}
if (isset($_GET['logout'])) {
    unset($_SESSION['grader_authed'], $_SESSION['grader_id'], $_SESSION['grader_name']);
    header('Location: grade.php');
    exit;
}

$imgExts = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];

// 載入所有考生資料
$studentData  = [];
$gradedCount  = 0;
$lockedCount  = 0;

if ($authed) {
    foreach ($users as $uid => $u) {
        $fn = $uid . '_' . $u['NAME'];
        $fp = $base . DIRECTORY_SEPARATOR . $fn;
        $grades   = get_grades($fp);
        $score    = calc_total_score($grades);
        $isLocked = !empty($grades['readonly']);

        $answered = 0; $totalQ = 0;
        $answerFiles = [];
        foreach ($config['questions'] as $q) {
            foreach ($q['subs'] as $s) {
                $totalQ++;
                $key = $q['no'] . '-' . $s['no'];
                $af  = is_dir($fp) ? find_answer_file($fp, $q['no'], $s['no']) : null;
                if ($af) $answered++;
                $answerFiles[$key] = $af;
            }
        }

        $hasGrade = !empty($grades['questions']) && array_filter($grades['questions'], fn($g) => $g['score'] !== null);
        if ($hasGrade) $gradedCount++;
        if ($isLocked) $lockedCount++;

        $studentData[$uid] = [
            'name'        => $u['NAME'],
            'fn'          => $fn,
            'fp'          => $fp,
            'grades'      => $grades,
            'score'       => $score,
            'answered'    => $answered,
            'totalQ'      => $totalQ,
            'answerFiles' => $answerFiles,
            'locked'      => $isLocked,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>批改管理 — <?= htmlspecialchars($config['exam_name']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { --primary: #1a3a6b; }
        body { background: #f0f2f5; }
        .top-bar { background: var(--primary); color: #fff; padding: 12px 24px; }
        .accordion-item { border: none; margin-bottom: 10px; border-radius: 8px !important; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .accordion-button { font-weight: 600; }
        .accordion-button:not(.collapsed) { background: #fff8ec; color: #a04000; box-shadow: none; }
        .accordion-button:focus { box-shadow: none; }

        /* 考生答案區 */
        .answer-box {
            background: #f0f6ff;
            border: 1px solid #c8daf7;
            border-radius: 6px;
            padding: 12px 14px;
            min-height: 60px;
            font-size: .93em;
            white-space: pre-wrap;
            word-break: break-word;
            line-height: 1.65;
            color: #1a2d4f;
        }
        .answer-box.no-answer {
            background: #f8f9fa;
            border-color: #dee2e6;
            color: #adb5bd;
            font-style: italic;
        }
        .answer-label {
            font-size: .75em;
            font-weight: 700;
            color: #1a3a6b;
            text-transform: uppercase;
            letter-spacing: .06em;
            margin-bottom: 5px;
        }

        /* 批改輸入區 */
        .grade-zone {
            background: #fffdf5;
            border: 1px solid #fde8bc;
            border-radius: 6px;
            padding: 12px 14px;
            margin-top: 10px;
        }
        .grade-zone label { font-size: .83em; font-weight: 600; color: #7d5000; }
        .score-input { max-width: 90px; }
        .save-status { font-size: .78em; }

        /* 評分說明提示列 */
        .scoring-hint {
            background: #eaf4ea;
            border-left: 3px solid #198754;
            padding: 6px 12px;
            font-size: .83em;
            color: #145a32;
            line-height: 1.5;
        }

        /* 題目問答卡 */
        .q-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 14px;
            overflow: hidden;
        }
        .q-card-header {
            background: #f4f7fd;
            padding: 8px 14px;
            font-size: .9em;
            font-weight: 600;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .q-card-body { padding: 14px; }

        /* 圖片預覽 */
        .ans-thumb {
            max-width: 100%;
            max-height: 300px;
            border-radius: 4px;
            border: 1px solid #c8daf7;
            cursor: pointer;
        }
        /* 已存徽章動畫 */
        .flash-saved { animation: flashGreen .6s ease; }
        @keyframes flashGreen {
            0%,100% { background: #d1e7dd; }
            50%      { background: #badbcc; }
        }
    </style>
</head>
<body>

<div class="top-bar d-flex justify-content-between align-items-center">
    <div>
        <strong><i class="bi bi-pen-fill me-2"></i>批改管理</strong>
        <span class="opacity-75 ms-2">— <?= htmlspecialchars($config['exam_name']) ?></span>
    </div>
    <?php if ($authed): ?>
    <div class="d-flex align-items-center gap-3">
        <span class="small opacity-75">
            <i class="bi bi-person-check-fill me-1"></i><?= htmlspecialchars($graderName) ?>
        </span>
        <a href="setup.php" class="btn btn-sm btn-outline-light">
            <i class="bi bi-gear"></i> 管理後台
        </a>
        <a href="?logout=1" class="btn btn-sm btn-outline-light">登出</a>
    </div>
    <?php endif; ?>
</div>

<div class="container py-4" style="max-width:960px;">

<?php if (!$authed): ?>
    <!-- 登入表單 -->
    <div class="card shadow-sm mx-auto" style="max-width:400px; margin-top:80px;">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="bi bi-pen-fill fs-1 text-warning"></i>
                <h5 class="mt-2 mb-0">批改者登入</h5>
                <div class="text-muted small mt-1"><?= htmlspecialchars($config['exam_name']) ?></div>
            </div>
            <?php if ($pwError): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($pwError) ?></div>
            <?php endif; ?>
            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label fw-semibold">員工編號</label>
                    <input type="text" name="grader_id"
                           class="form-control text-center text-uppercase"
                           placeholder="員工編號"
                           value="<?= htmlspecialchars(strtoupper($_POST['grader_id'] ?? '')) ?>"
                           autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">生日八碼</label>
                    <input type="password" name="grader_birth"
                           class="form-control text-center"
                           placeholder="西元年生日八碼">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">批改密碼</label>
                    <input type="password" name="grader_pw"
                           class="form-control text-center"
                           placeholder="批改密碼">
                </div>
                <button class="btn btn-warning w-100 fw-semibold">進入批改界面</button>
            </form>
        </div>
    </div>

<?php else: ?>

    <!-- 統計列 -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card text-center py-3 shadow-sm">
                <div class="text-muted small">考生總數</div>
                <div class="fs-3 fw-bold text-primary"><?= count($users) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center py-3 shadow-sm">
                <div class="text-muted small">已批改</div>
                <div class="fs-3 fw-bold text-warning"><?= $gradedCount ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center py-3 shadow-sm">
                <div class="text-muted small">已鎖定（唯讀）</div>
                <div class="fs-3 fw-bold text-danger"><?= $lockedCount ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center py-3 shadow-sm">
                <div class="text-muted small">尚未鎖定</div>
                <div class="fs-3 fw-bold text-success"><?= count($users) - $lockedCount ?></div>
            </div>
        </div>
    </div>

    <!-- 考生批改手風琴 -->
    <div class="accordion" id="gradeAccordion">
    <?php foreach ($studentData as $uid => $sd):
        $pct      = $sd['totalQ'] > 0 ? round($sd['answered'] / $sd['totalQ'] * 100) : 0;
        $barCls   = $pct === 100 ? 'bg-success' : ($pct > 0 ? 'bg-primary' : 'bg-secondary');
    ?>
        <div class="accordion-item" id="wrap-<?= htmlspecialchars($uid) ?>">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#stu-<?= htmlspecialchars($uid) ?>">
                    <!-- 左側：姓名與編號 -->
                    <span class="me-3">
                        <strong><?= htmlspecialchars($sd['name']) ?></strong>
                        <span class="text-muted fw-normal ms-1"><?= htmlspecialchars($uid) ?></span>
                    </span>
                    <!-- 完成度 -->
                    <span class="me-3 d-none d-md-inline-flex align-items-center gap-1" style="min-width:120px;">
                        <span class="small text-muted"><?= $sd['answered'] ?>/<?= $sd['totalQ'] ?></span>
                        <div class="progress flex-grow-1" style="height:6px;min-width:50px;">
                            <div class="progress-bar <?= $barCls ?>" style="width:<?= $pct ?>%"></div>
                        </div>
                    </span>
                    <!-- 得分 -->
                    <span id="score-badge-<?= htmlspecialchars($uid) ?>" class="me-2">
                        <?php if ($sd['score'] !== null): ?>
                            <span class="badge bg-warning text-dark"><?= $sd['score'] ?> 分</span>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border">未計分</span>
                        <?php endif; ?>
                    </span>
                    <!-- 唯讀狀態 -->
                    <span id="lock-badge-<?= htmlspecialchars($uid) ?>">
                        <?php if ($sd['locked']): ?>
                            <span class="badge bg-danger"><i class="bi bi-lock-fill"></i> 唯讀</span>
                        <?php else: ?>
                            <span class="badge bg-success"><i class="bi bi-unlock-fill"></i> 開放</span>
                        <?php endif; ?>
                    </span>
                </button>
            </h2>
            <div id="stu-<?= htmlspecialchars($uid) ?>" class="accordion-collapse collapse">
                <div class="accordion-body pt-3">

                    <!-- 操作列 -->
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-3 pb-3 border-bottom">
                        <div id="total-score-<?= htmlspecialchars($uid) ?>" class="me-auto">
                            <?php if ($sd['score'] !== null): ?>
                                <span class="fw-semibold">總分：</span>
                                <span class="fs-5 fw-bold text-warning"><?= $sd['score'] ?> 分</span>
                            <?php else: ?>
                                <span class="text-muted small">尚未完整計分</span>
                            <?php endif; ?>
                        </div>
                        <button class="btn btn-sm <?= $sd['locked'] ? 'btn-success' : 'btn-danger' ?>"
                                id="toggle-btn-<?= htmlspecialchars($uid) ?>"
                                onclick="toggleLock('<?= htmlspecialchars($uid) ?>', <?= $sd['locked'] ? 'false' : 'true' ?>)">
                            <i class="bi <?= $sd['locked'] ? 'bi-unlock-fill' : 'bi-lock-fill' ?> me-1"></i>
                            <?= $sd['locked'] ? '暫時開放（解除唯讀）' : '完成批改並鎖定（設為唯讀）' ?>
                        </button>
                    </div>

                    <!-- 題目批改 -->
                    <?php foreach ($config['questions'] as $qg): ?>
                        <?php if (!empty($qg['description'])): ?>
                            <div class="text-muted small mb-2 ps-1">
                                <strong>第 <?= $qg['no'] ?> 大題：<?= htmlspecialchars($qg['title']) ?></strong>
                                — <?= htmlspecialchars($qg['description']) ?>
                            </div>
                        <?php else: ?>
                            <div class="fw-semibold small mb-2 ps-1">第 <?= $qg['no'] ?> 大題：<?= htmlspecialchars($qg['title']) ?></div>
                        <?php endif; ?>

                        <?php foreach ($qg['subs'] as $sg):
                            $key  = $qg['no'] . '-' . $sg['no'];
                            $af   = $sd['answerFiles'][$key] ?? null;
                            $ext  = $af ? strtolower(pathinfo($af, PATHINFO_EXTENSION)) : '';
                            $isImg = in_array($ext, $imgExts);
                            $isTxt = ($ext === 'txt');
                            $qGrade   = $sd['grades']['questions'][$key] ?? null;
                            $savedScore   = $qGrade['score'] ?? '';
                            $savedComment = $qGrade['comment'] ?? '';
                            $savedAt      = $qGrade['graded_at'] ?? '';
                        ?>
                        <div class="q-card">
                            <div class="q-card-header">
                                <span class="flex-grow-1 me-2">
                                    <span class="badge bg-secondary me-1"><?= $key ?></span>
                                    <?= htmlspecialchars($sg['title']) ?>
                                </span>
                                <span id="qscore-<?= htmlspecialchars($uid) ?>-<?= $key ?>" class="text-nowrap flex-shrink-0">
                                    <?php if ($savedScore !== '' && $savedScore !== null): ?>
                                        <span class="badge bg-warning text-dark"><?= (int)$savedScore ?> 分</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">未計分</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php if (!empty($sg['description'])): ?>
                            <div class="scoring-hint">
                                <i class="bi bi-info-circle-fill me-1"></i><?= htmlspecialchars($sg['description']) ?>
                            </div>
                            <?php endif; ?>
                            <div class="q-card-body">
                                <!-- 學生答案 -->
                                <div class="answer-label"><i class="bi bi-person-fill me-1"></i>學生作答</div>
                                <?php if (!$af): ?>
                                    <div class="answer-box no-answer">（尚未作答）</div>
                                <?php elseif ($isImg): ?>
                                    <div class="answer-box p-2">
                                        <img src="grade_download.php?id=<?= urlencode($uid) ?>&q=<?= urlencode($key) ?>"
                                             class="ans-thumb"
                                             onclick="window.open(this.src,'_blank')"
                                             alt="考生上傳圖片">
                                        <div class="mt-1">
                                            <a href="grade_download.php?id=<?= urlencode($uid) ?>&q=<?= urlencode($key) ?>"
                                               target="_blank" class="btn btn-sm btn-outline-primary py-0">
                                                <i class="bi bi-download"></i> <?= htmlspecialchars(basename($af)) ?>
                                            </a>
                                        </div>
                                    </div>
                                <?php elseif ($isTxt): ?>
                                    <div class="answer-box"><?= htmlspecialchars(file_get_contents($af)) ?></div>
                                <?php else: ?>
                                    <div class="answer-box">
                                        <a href="grade_download.php?id=<?= urlencode($uid) ?>&q=<?= urlencode($key) ?>"
                                           target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-download me-1"></i><?= htmlspecialchars(basename($af)) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <!-- 批改區 -->
                                <div class="grade-zone">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-auto">
                                            <label>分數</label>
                                            <input type="number" min="0"
                                                   class="form-control form-control-sm score-input"
                                                   id="score-<?= htmlspecialchars($uid) ?>-<?= $key ?>"
                                                   value="<?= htmlspecialchars((string)$savedScore) ?>"
                                                   placeholder="分數">
                                        </div>
                                        <div class="col">
                                            <label>批改說明</label>
                                            <textarea class="form-control form-control-sm" rows="2"
                                                      id="comment-<?= htmlspecialchars($uid) ?>-<?= $key ?>"
                                                      placeholder="輸入批改說明（可空白）..."><?= htmlspecialchars($savedComment) ?></textarea>
                                        </div>
                                        <div class="col-auto">
                                            <button class="btn btn-warning btn-sm"
                                                    onclick="saveGrade('<?= htmlspecialchars($uid) ?>', '<?= $key ?>')">
                                                <i class="bi bi-save"></i> 儲存
                                            </button>
                                        </div>
                                    </div>
                                    <div class="save-status text-muted mt-1"
                                         id="gstatus-<?= htmlspecialchars($uid) ?>-<?= $key ?>">
                                        <?= $savedAt ? '上次儲存：' . htmlspecialchars($savedAt) : '' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>

                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div><!-- /accordion -->

<?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($authed): ?>
<script>
async function saveGrade(uid, q) {
    const scoreEl   = document.getElementById('score-'   + uid + '-' + q);
    const commentEl = document.getElementById('comment-' + uid + '-' + q);
    const statusEl  = document.getElementById('gstatus-' + uid + '-' + q);
    const qBadge    = document.getElementById('qscore-'  + uid + '-' + q);

    statusEl.textContent = '儲存中...';
    statusEl.className   = 'save-status text-muted mt-1';

    const form = new FormData();
    form.append('student_id', uid);
    form.append('q',          q);
    form.append('score',      scoreEl.value.trim());
    form.append('comment',    commentEl.value.trim());

    try {
        const res  = await fetch('grade_save.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
            statusEl.textContent = '上次儲存：' + data.time;
            statusEl.className   = 'save-status text-success mt-1';
            // 更新題目分數徽章
            const sc = scoreEl.value.trim();
            qBadge.innerHTML = sc !== '' ?
                '<span class="badge bg-warning text-dark">' + parseInt(sc) + ' 分</span>' :
                '<span class="badge bg-light text-muted border">未計分</span>';
            // 更新總分顯示
            updateTotalScore(uid, data.total);
            // 閃爍動畫
            statusEl.closest('.grade-zone').classList.add('flash-saved');
            setTimeout(() => statusEl.closest('.grade-zone').classList.remove('flash-saved'), 700);
        } else {
            statusEl.textContent = '錯誤：' + data.message;
            statusEl.className   = 'save-status text-danger mt-1';
        }
    } catch (e) {
        statusEl.textContent = '儲存失敗，請重試';
        statusEl.className   = 'save-status text-danger mt-1';
    }
}

function updateTotalScore(uid, total) {
    const totalEl = document.getElementById('total-score-' + uid);
    const scoreBadge = document.getElementById('score-badge-' + uid);
    if (total !== null) {
        totalEl.innerHTML = '<span class="fw-semibold">總分：</span><span class="fs-5 fw-bold text-warning">' + total + ' 分</span>';
        scoreBadge.innerHTML = '<span class="badge bg-warning text-dark">' + total + ' 分</span>';
    } else {
        totalEl.innerHTML = '<span class="text-muted small">尚未完整計分</span>';
        scoreBadge.innerHTML = '<span class="badge bg-light text-muted border">未計分</span>';
    }
}

async function toggleLock(uid, toLock) {
    const btn = document.getElementById('toggle-btn-' + uid);
    const lkBadge = document.getElementById('lock-badge-' + uid);
    btn.disabled = true;
    btn.textContent = '處理中...';

    const form = new FormData();
    form.append('student_id', uid);
    form.append('readonly',   toLock ? '1' : '0');

    try {
        const res  = await fetch('grade_toggle.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
            if (data.readonly) {
                btn.innerHTML = '<i class="bi bi-unlock-fill me-1"></i>暫時開放（解除唯讀）';
                btn.className = 'btn btn-sm btn-success';
                btn.onclick   = () => toggleLock(uid, false);
                lkBadge.innerHTML = '<span class="badge bg-danger"><i class="bi bi-lock-fill"></i> 唯讀</span>';
            } else {
                btn.innerHTML = '<i class="bi bi-lock-fill me-1"></i>完成批改並鎖定（設為唯讀）';
                btn.className = 'btn btn-sm btn-danger';
                btn.onclick   = () => toggleLock(uid, true);
                lkBadge.innerHTML = '<span class="badge bg-success"><i class="bi bi-unlock-fill"></i> 開放</span>';
            }
        } else {
            alert('操作失敗：' + data.message);
        }
    } catch (e) {
        alert('操作失敗，請重試');
    } finally {
        btn.disabled = false;
    }
}
</script>
<?php endif; ?>
</body>
</html>
