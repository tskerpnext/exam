<?php
require_once __DIR__ . '/lib.php';
require_session_redirect();

$config     = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
$id         = $_SESSION['id'];
$name       = $_SESSION['name'];
$email      = $_SESSION['email'];
$folderPath = get_folder_path();
$saveTimes  = get_last_save_times($folderPath);
$grades        = get_grades($folderPath);
$readonly      = !empty($grades['readonly']);
$totalScore    = calc_total_score($grades);
$lockedByName  = $grades['locked_by_name'] ?? '';

// 計時器設定
$examStart   = $config['exam_start'] ?? '';
$examEnd     = $config['exam_end']   ?? '';
$timerEndTs  = ($examEnd   !== '') ? strtotime($examEnd)   : null;
$timerStartTs= ($examStart !== '') ? strtotime($examStart) : null;
$nowTs       = time();
$examNotStarted = $timerStartTs && $nowTs < $timerStartTs;
$examExpired    = $timerEndTs   && $nowTs > $timerEndTs;

// 計算總進度
$total = $answered = 0;
foreach ($config['questions'] as $q) {
    foreach ($q['subs'] as $s) {
        $total++;
        if (find_answer_file($folderPath, $q['no'], $s['no'])) $answered++;
    }
}
$pct = $total > 0 ? round($answered / $total * 100) : 0;
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($config['exam_name']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { --primary: #1a3a6b; }
        body { background: #f0f2f5; }
        .top-bar { background: var(--primary); color: #fff; padding: 10px 20px; }
        .welcome-bar { background: #e8f0fe; border-left: 4px solid var(--primary); }
        .accordion-item { border: none; margin-bottom: 12px; border-radius: 8px !important; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .accordion-button { font-weight: 600; }
        .accordion-button:not(.collapsed) { background: #eef2fb; color: var(--primary); }
        .sub-card { border-radius: 6px; }
        .sub-card.answered { border-color: #198754 !important; }
        .sub-card.unanswered { border-color: #dc3545 !important; }
        /* 批改回饋樣式 */
        .grader-block {
            background: #fff8ec;
            border-left: 4px solid #fd7e14;
            border-radius: 0 6px 6px 0;
            padding: 12px 16px;
            margin-top: 10px;
        }
        .grader-block .grader-label {
            font-size: .78em;
            font-weight: 700;
            color: #b84a00;
            letter-spacing: .04em;
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 6px;
        }
        .grader-block .grader-comment {
            font-family: 'Noto Serif TC', 'KaiTi', '標楷體', serif;
            color: #4a3000;
            white-space: pre-wrap;
            word-break: break-word;
            font-size: .97em;
            line-height: 1.7;
        }
        .grader-score-badge {
            background: #fd7e14;
            color: #fff;
            font-weight: 700;
            font-size: .9em;
            padding: 2px 10px;
            border-radius: 12px;
        }
        .readonly-banner {
            background: linear-gradient(135deg, #0d6efd, #1a3a6b);
            color: #fff;
            border-radius: 10px;
            padding: 18px 24px;
        }
        .score-display {
            font-size: 2.8em;
            font-weight: 800;
            line-height: 1;
        }
        textarea[readonly] {
            background-color: #f8f9fa;
            cursor: default;
        }
    </style>
</head>
<body>

<!-- 頂部導覽列 -->
<div class="top-bar d-flex justify-content-between align-items-center">
    <div>
        <strong><?= htmlspecialchars($config['exam_name']) ?></strong>
        <span class="badge bg-secondary ms-2"><?= htmlspecialchars($config['exam_code']) ?></span>
        <?php if ($readonly): ?>
            <span class="badge bg-warning text-dark ms-2"><i class="bi bi-lock-fill"></i> 已批改（唯讀）</span>
        <?php endif; ?>
    </div>
    <div class="d-flex align-items-center gap-3">
        <?php if ($timerEndTs && !$readonly): ?>
        <span id="exam-timer" class="badge fs-6 px-3 py-2 bg-light text-dark border fw-bold" title="考試剩餘時間">
            <i class="bi bi-stopwatch me-1"></i><span id="timer-display">--:--</span>
        </span>
        <?php endif; ?>
        <span class="small opacity-75"><i class="bi bi-person-badge"></i> <?= htmlspecialchars($id) ?> <?= htmlspecialchars($name) ?></span>
        <a href="logout.php" class="btn btn-sm btn-outline-light">離開</a>
    </div>
</div>

<?php if ($examNotStarted): ?>
<div class="alert alert-warning text-center m-3 fw-semibold">
    <i class="bi bi-clock me-1"></i>考試尚未開始，開始時間：<?= htmlspecialchars($examStart) ?>
</div>
<?php endif; ?>
<?php if ($examExpired && !$readonly): ?>
<div class="alert alert-danger text-center m-3 fw-semibold" id="exam-expired-banner">
    <i class="bi bi-x-octagon-fill me-1"></i>考試時間已截止（<?= htmlspecialchars($examEnd) ?>），無法繼續作答。
</div>
<?php endif; ?>

<div class="container py-4">

    <!-- 歡迎訊息 -->
    <div class="welcome-bar rounded p-3 mb-4 d-flex justify-content-between align-items-center">
        <div>
            <strong><?= htmlspecialchars($name) ?></strong> 您好，歡迎參加 <?= htmlspecialchars($config['exam_name']) ?>。
            <span class="text-muted small ms-2"><i class="bi bi-envelope"></i> <?= htmlspecialchars($email) ?></span>
        </div>
        <span class="badge bg-primary">員工編號：<?= htmlspecialchars($id) ?></span>
    </div>

    <?php if ($readonly): ?>
    <!-- 批改成績橫幅 -->
    <div class="readonly-banner mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-award-fill fs-4"></i>
                <span class="fw-bold fs-5">批改已完成</span>
            </div>
            <div class="opacity-75 small">您的答案已由批改者審閱，以下為各題批改結果。</div>
            <?php if ($lockedByName !== ''): ?>
            <div class="mt-1 opacity-90 small">
                <i class="bi bi-person-check-fill me-1"></i>批改者：<strong><?= htmlspecialchars($lockedByName) ?></strong>
            </div>
            <?php endif; ?>
        </div>
        <div class="text-center">
            <?php if ($totalScore !== null): ?>
                <div class="small opacity-75 mb-1">本次考試得分</div>
                <div class="score-display"><?= $totalScore ?><span class="fs-4 fw-normal"> 分</span></div>
            <?php else: ?>
                <div class="small opacity-75">批改進行中，尚未全部計分</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 作答進度 -->
    <div class="card shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="d-flex justify-content-between mb-1">
                <span class="fw-semibold">作答進度</span>
                <span id="progress-text"><?= $answered ?> / <?= $total ?> 題已作答</span>
            </div>
            <div class="progress" style="height:18px;">
                <div class="progress-bar bg-success" id="progress-bar"
                     style="width:<?= $pct ?>%"><?= $pct ?>%</div>
            </div>
        </div>
    </div>

    <!-- 題目手風琴 -->
    <div class="accordion" id="examAccordion">
    <?php foreach ($config['questions'] as $q):
        $qAnswered = 0;
        foreach ($q['subs'] as $s) {
            if (find_answer_file($folderPath, $q['no'], $s['no'])) $qAnswered++;
        }
        $qTotal  = count($q['subs']);
        $allDone = ($qAnswered === $qTotal);
    ?>
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button <?= $q['no'] > 1 ? 'collapsed' : '' ?>" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#q<?= $q['no'] ?>"
                        aria-expanded="<?= $q['no'] === 1 ? 'true' : 'false' ?>">
                    第 <?= $q['no'] ?> 大題：<?= htmlspecialchars($q['title']) ?>
                    <span class="badge ms-3 <?= $allDone ? 'bg-success' : 'bg-secondary' ?>"
                          id="qbadge-<?= $q['no'] ?>"><?= $qAnswered ?>/<?= $qTotal ?></span>
                </button>
            </h2>
            <div id="q<?= $q['no'] ?>" class="accordion-collapse collapse <?= $q['no'] === 1 ? 'show' : '' ?>">
                <div class="accordion-body">
                    <?php if (!empty($q['description'])): ?>
                        <p class="text-muted mb-3"><?= linkify($q['description']) ?></p>
                    <?php endif; ?>

                    <?php foreach ($q['subs'] as $s):
                        $key        = $q['no'] . '-' . $s['no'];
                        $existing   = find_answer_file($folderPath, $q['no'], $s['no']);
                        $extName    = $existing ? basename($existing) : '';
                        $isDone     = (bool)$existing;
                        $txtContent = '';
                        if ($isDone && pathinfo($existing, PATHINFO_EXTENSION) === 'txt') {
                            $txtContent = file_get_contents($existing);
                        }
                        $lastSaveTime = $saveTimes[$key] ?? null;
                        if (!$lastSaveTime && $existing) {
                            $lastSaveTime = date('Y-m-d H:i:s', filemtime($existing));
                        }
                        $saveStatusText  = $lastSaveTime ? '上次存檔：' . $lastSaveTime : '尚未存檔';
                        $saveStatusClass = $lastSaveTime ? 'text-success' : 'text-warning';

                        // 取得此題批改資料
                        $qGrade      = $grades['questions'][$key] ?? null;
                        $qScore      = $qGrade['score'] ?? null;
                        $qComment    = $qGrade['comment'] ?? '';
                        $qGraderName = $qGrade['grader_name'] ?? '';
                    ?>
                        <div class="card sub-card border mb-3 <?= $isDone ? 'answered' : 'unanswered' ?>"
                             id="card-<?= $key ?>">
                            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                                <span>
                                    <strong class="text-primary"><?= $key ?></strong>
                                    &nbsp;<?= linkify($s['title']) ?>
                                </span>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($readonly && $qScore !== null): ?>
                                        <span class="grader-score-badge"><?= (int)$qScore ?> 分</span>
                                    <?php endif; ?>
                                    <span class="badge <?= $isDone ? 'bg-success' : 'bg-danger' ?>"
                                          id="badge-<?= $key ?>"><?= $isDone ? '已作答' : '未作答' ?></span>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($s['description'])): ?>
                                    <p class="text-muted small mb-3"><?= linkify($s['description']) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($s['image_url'])): ?>
                                    <div class="mb-3 text-center">
                                        <img src="<?= htmlspecialchars($s['image_url']) ?>"
                                             alt="題目圖片"
                                             class="img-fluid rounded border"
                                             style="max-height:400px; cursor:pointer;"
                                             onclick="window.open(this.src,'_blank')">
                                    </div>
                                <?php endif; ?>

                                <?php if ($s['type'] === 'text'): ?>
                                    <!-- 文字作答 -->
                                    <textarea class="form-control mb-2" rows="6"
                                              id="text-<?= $key ?>"
                                              <?= $readonly ? 'readonly' : '' ?>
                                              placeholder="請在此輸入您的答案..."><?= htmlspecialchars($txtContent) ?></textarea>
                                    <?php if (!$readonly): ?>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button class="btn btn-primary btn-sm"
                                                onclick="saveText('<?= $key ?>', <?= $q['no'] ?>)">
                                            <i class="bi bi-save"></i> 儲存答案
                                        </button>
                                        <a href="download.php?q=<?= $key ?>" class="btn btn-outline-secondary btn-sm <?= $isDone ? '' : 'd-none' ?>"
                                           id="dl-<?= $key ?>">
                                            <i class="bi bi-download"></i> 下載答案
                                        </a>
                                        <span class="ms-auto small <?= $saveStatusClass ?>" id="status-<?= $key ?>"><?= htmlspecialchars($saveStatusText) ?></span>
                                    </div>
                                    <?php else: ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($isDone): ?>
                                        <a href="download.php?q=<?= $key ?>" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-download"></i> 下載答案
                                        </a>
                                        <?php endif; ?>
                                        <span class="ms-auto small <?= $saveStatusClass ?>"><?= htmlspecialchars($saveStatusText) ?></span>
                                    </div>
                                    <?php endif; ?>

                                <?php else: ?>
                                    <!-- 檔案上傳 -->
                                    <?php if (!$readonly): ?>
                                    <div class="mb-2">
                                        <input type="file" class="form-control" id="file-<?= $key ?>"
                                               <?php if (!empty($s['accept']) && $s['accept'] !== '*'): ?>
                                                   accept="<?= htmlspecialchars($s['accept']) ?>"
                                               <?php endif; ?>>
                                        <div class="form-text">
                                            <?php if (!empty($s['accept']) && $s['accept'] !== '*'): ?>
                                                接受格式：<?= htmlspecialchars($s['accept']) ?>
                                            <?php endif; ?>
                                            最大 <?= $config['max_file_size_mb'] ?>MB
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <?php if (!$readonly): ?>
                                        <button class="btn btn-primary btn-sm"
                                                onclick="uploadFile('<?= $key ?>', <?= $q['no'] ?>)">
                                            <i class="bi bi-upload"></i> 上傳
                                        </button>
                                        <?php endif; ?>
                                        <a href="download.php?q=<?= $key ?>"
                                           class="btn btn-outline-success btn-sm <?= $isDone ? '' : 'd-none' ?>"
                                           id="dl-<?= $key ?>">
                                            <i class="bi bi-download"></i>
                                            <span id="dl-name-<?= $key ?>"><?= htmlspecialchars($extName) ?></span>
                                        </a>
                                        <span class="ms-auto small <?= $saveStatusClass ?>" id="status-<?= $key ?>"><?= htmlspecialchars($saveStatusText) ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($readonly && ($qScore !== null || $qComment !== '')): ?>
                                    <!-- 批改回饋 -->
                                    <div class="grader-block">
                                        <div class="grader-label">
                                            <i class="bi bi-chat-square-text-fill"></i>
                                            批改說明
                                            <?php if ($qScore !== null): ?>
                                                <span class="grader-score-badge ms-2"><?= (int)$qScore ?> 分</span>
                                            <?php endif; ?>
                                            <?php if ($qGraderName !== ''): ?>
                                                <span class="ms-1 fw-normal opacity-90">— <?= htmlspecialchars($qGraderName) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($qGrade['graded_at'])): ?>
                                                <span class="ms-auto fw-normal opacity-75"><?= htmlspecialchars($qGrade['graded_at']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($qComment !== ''): ?>
                                            <div class="grader-comment"><?= htmlspecialchars($qComment) ?></div>
                                        <?php else: ?>
                                            <div class="text-muted small fst-italic">（無文字說明）</div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!$readonly): ?>
<script>
let answeredCount = <?= $answered ?>;
const totalCount  = <?= $total ?>;

// 考試計時器
<?php if ($timerEndTs && !$readonly): ?>
(function() {
    const endTs = <?= $timerEndTs ?> * 1000;
    const display = document.getElementById('timer-display');
    const timerBadge = document.getElementById('exam-timer');

    function tick() {
        const remaining = Math.floor((endTs - Date.now()) / 1000);
        if (remaining <= 0) {
            display.textContent = '00:00';
            timerBadge.classList.replace('bg-light', 'bg-danger');
            timerBadge.classList.replace('text-dark', 'text-white');
            // 停用所有作答元素
            document.querySelectorAll('textarea, input[type="file"], button').forEach(el => el.disabled = true);
            const banner = document.getElementById('exam-expired-banner');
            if (!banner) {
                const div = document.createElement('div');
                div.className = 'alert alert-danger text-center m-3 fw-semibold';
                div.innerHTML = '<i class="bi bi-x-octagon-fill me-1"></i>考試時間已截止，無法繼續作答。';
                document.querySelector('.container').prepend(div);
            }
            return;
        }
        const h = Math.floor(remaining / 3600);
        const m = Math.floor((remaining % 3600) / 60);
        const s = remaining % 60;
        const pad = n => String(n).padStart(2, '0');
        display.textContent = h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
        // 剩餘 5 分鐘變橘色警示
        if (remaining <= 300) {
            timerBadge.classList.replace('bg-light', 'bg-warning');
        }
        setTimeout(tick, 1000);
    }
    tick();
})();
<?php endif; ?>

// 每 2 分鐘送一次心跳，讓伺服器記錄考生仍在線上
setInterval(() => {
    fetch('ping.php', { method: 'POST' }).catch(() => {});
}, 120000);

document.addEventListener('DOMContentLoaded', () => {
    const saved = sessionStorage.getItem('openAccordion');
    if (saved) {
        const el = document.getElementById(saved);
        if (el && !el.classList.contains('show')) {
            bootstrap.Collapse.getOrCreateInstance(el).show();
        }
        sessionStorage.removeItem('openAccordion');
    }
});

function setStatus(key, msg, type) {
    const el = document.getElementById('status-' + key);
    if (el) { el.textContent = msg; el.className = 'ms-auto small text-' + type; }
}

function markAnswered(key, qNo, filename) {
    const card  = document.getElementById('card-' + key);
    const badge = document.getElementById('badge-' + key);
    const dl    = document.getElementById('dl-' + key);
    card.classList.replace('unanswered', 'answered');
    badge.textContent = '已作答';
    badge.className   = 'badge bg-success';
    if (dl) dl.classList.remove('d-none');
    const dlName = document.getElementById('dl-name-' + key);
    if (dlName && filename) dlName.textContent = filename;
    updateQBadge(qNo);
    answeredCount++;
    const pct = Math.round(answeredCount / totalCount * 100);
    document.getElementById('progress-text').textContent = answeredCount + ' / ' + totalCount + ' 題已作答';
    const bar = document.getElementById('progress-bar');
    bar.style.width = pct + '%';
    bar.textContent = pct + '%';
}

function updateQBadge(qNo) {
    const badge = document.getElementById('qbadge-' + qNo);
    if (!badge) return;
    const parts  = badge.textContent.split('/');
    const newDone = parseInt(parts[0]) + 1;
    const total   = parseInt(parts[1]);
    badge.textContent = newDone + '/' + total;
    if (newDone >= total) badge.className = 'badge ms-3 bg-success';
}

async function saveText(key, qNo) {
    const text = document.getElementById('text-' + key).value.trim();
    if (!text) { setStatus(key, '請輸入答案後再儲存', 'warning'); return; }
    setStatus(key, '儲存中...', 'muted');
    const form = new FormData();
    form.append('q', key);
    form.append('text', text);
    try {
        const res  = await fetch('save.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
            setStatus(key, '上次存檔：' + data.time, 'success');
            const dl = document.getElementById('dl-' + key);
            if (dl) dl.classList.remove('d-none');
            if (!document.getElementById('card-' + key).classList.contains('answered')) {
                markAnswered(key, qNo, key + '.txt');
            }
        } else {
            setStatus(key, '錯誤：' + data.message, 'danger');
        }
    } catch (e) {
        setStatus(key, '儲存失敗，請重試', 'danger');
    }
}

async function uploadFile(key, qNo) {
    const input = document.getElementById('file-' + key);
    if (!input.files.length) { setStatus(key, '請先選擇檔案', 'warning'); return; }
    setStatus(key, '上傳中...', 'muted');
    const form = new FormData();
    form.append('q', key);
    form.append('file', input.files[0]);
    try {
        const res  = await fetch('upload.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
            setStatus(key, '上次存檔：' + data.time, 'success');
            const dlName = document.getElementById('dl-name-' + key);
            if (dlName) dlName.textContent = data.filename;
            if (!document.getElementById('card-' + key).classList.contains('answered')) {
                markAnswered(key, qNo, data.filename);
            }
        } else {
            setStatus(key, '錯誤：' + data.message, 'danger');
        }
    } catch (e) {
        setStatus(key, '上傳失敗，請重試', 'danger');
    }
}
</script>
<?php endif; ?>
</body>
</html>
