<?php
require_once __DIR__ . '/lib.php';
session_start();

if (!isset($_SESSION['setup_authed']) || $_SESSION['setup_authed'] !== true) {
    header('Location: setup.php');
    exit;
}

$configFile = __DIR__ . '/config.json';
$config     = json_decode(file_get_contents($configFile), true);
$saved      = false;
$saveError  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['questions_json'])) {
    $incoming = json_decode($_POST['questions_json'], true);
    if (is_array($incoming)) {
        foreach ($incoming as $qi => &$q) {
            $q['no'] = $qi + 1;
            foreach ($q['subs'] as $si => &$s) {
                $s['no'] = $si + 1;
                if (empty($s['image_url'])) unset($s['image_url']);
                if ($s['type'] !== 'file') {
                    unset($s['accept']);
                } elseif (empty($s['accept'])) {
                    $s['accept'] = '*';
                }
            }
            unset($s);
        }
        unset($q);
        $config['questions'] = $incoming;
        $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (file_put_contents($configFile, $json) !== false) {
            $saved  = true;
            $config = json_decode(file_get_contents($configFile), true);
        } else {
            $saveError = '寫入 config.json 失敗，請確認檔案有寫入權限。';
        }
    } else {
        $saveError = '提交資料格式錯誤。';
    }
}

$questions = $config['questions'] ?? [];
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>出題管理 — <?= htmlspecialchars($config['exam_name']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { --accent: #1a3a6b; }
        body { background: #f0f2f5; padding-bottom: 60px; }

        /* ── Top bar ── */
        .top-bar {
            background: var(--accent);
            color: #fff;
            padding: 10px 24px;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 2px 8px rgba(0,0,0,.25);
        }

        /* ── Question card (大題) ── */
        .q-card {
            border: none;
            border-radius: 8px;
            border-top: 4px solid var(--accent);
            box-shadow: 0 1px 6px rgba(0,0,0,.1);
            transition: box-shadow .15s;
        }
        .q-card:focus-within {
            box-shadow: 0 3px 16px rgba(26,58,107,.2);
        }
        .q-card .card-header {
            border-radius: 0 !important;
            border-bottom: 1px solid #e9ecef;
        }

        /* ── Sub-question card (小題) ── */
        .sub-card {
            border: 1px solid #dee2e6;
            border-radius: 6px;
            background: #f8f9fa;
            transition: border-color .15s, background .15s;
        }
        .sub-card:focus-within {
            background: #fff;
            border-color: #86b7fe;
        }

        /* ── Number circles ── */
        .q-num {
            background: var(--accent);
            color: #fff;
            border-radius: 50%;
            width: 30px; height: 30px;
            display: inline-flex;
            align-items: center; justify-content: center;
            font-size: .85em; font-weight: 700;
            flex-shrink: 0;
        }
        .sub-num {
            background: #6c757d;
            color: #fff;
            border-radius: 50%;
            width: 22px; height: 22px;
            display: inline-flex;
            align-items: center; justify-content: center;
            font-size: .75em; font-weight: 700;
            flex-shrink: 0;
        }

        /* ── Type chips ── */
        .type-chip {
            padding: 2px 10px;
            border-radius: 12px;
            font-size: .78em;
            font-weight: 600;
            white-space: nowrap;
        }
        .type-text { background: #e8f0fe; color: #1a73e8; }
        .type-file { background: #fce8e6; color: #d93025; }

        /* ── Add question button ── */
        .btn-add-q {
            border: 2px dashed #adb5bd;
            color: #6c757d;
            background: #fff;
            border-radius: 8px;
            font-size: 1em;
            transition: all .15s;
        }
        .btn-add-q:hover {
            border-color: var(--accent);
            color: var(--accent);
            background: #eef2fb;
        }

        textarea.form-control { resize: vertical; }
        .form-label { margin-bottom: .25rem; }
    </style>
</head>
<body>

<!-- Sticky top bar -->
<div class="top-bar d-flex justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3">
        <a href="setup.php" class="btn btn-sm btn-outline-light">
            <i class="bi bi-arrow-left"></i> 回管理頁
        </a>
        <div>
            <strong><i class="bi bi-pencil-square me-1"></i>出題管理</strong>
            <span class="opacity-75 ms-2 small d-none d-md-inline">
                — <?= htmlspecialchars($config['exam_name']) ?>
            </span>
        </div>
    </div>
    <button class="btn btn-warning fw-semibold px-4" onclick="collectAndSave()">
        <i class="bi bi-floppy-disk me-1"></i>儲存考題
    </button>
</div>

<!-- Hidden submit form -->
<form id="save-form" method="POST">
    <input type="hidden" name="questions_json" id="questions-json">
</form>

<div class="container py-4" style="max-width: 840px;">

    <!-- Alerts -->
    <?php if ($saved): ?>
    <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <span>考題已成功儲存！</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php elseif ($saveError): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <span><?= htmlspecialchars($saveError) ?></span>
    </div>
    <?php endif; ?>

    <!-- Summary row -->
    <div class="d-flex justify-content-between align-items-center mb-3 px-1">
        <span class="text-muted small">
            <i class="bi bi-list-check me-1"></i>
            共 <strong id="q-count">0</strong> 大題 ／
            <strong id="s-count">0</strong> 小題
        </span>
        <span class="text-muted small">
            <i class="bi bi-info-circle me-1"></i>修改後請點右上角「儲存考題」才會生效
        </span>
    </div>

    <!-- Questions rendered by JS -->
    <div id="questions-container"></div>

    <!-- Add question -->
    <button type="button" class="btn btn-add-q w-100 py-3 mt-1" onclick="addQuestion()">
        <i class="bi bi-plus-circle-fill me-2 fs-5"></i>新增大題
    </button>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Initial data from PHP
const INIT = <?= json_encode($questions, JSON_UNESCAPED_UNICODE) ?>;

/* ── HTML escape (safe for attribute values & tag content) ── */
function esc(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/`/g, '&#96;')
        .replace(/\$\{/g, '&#36;{');
}

/* ── Template: small question card (小題) ── */
function createSubCard(data, idx) {
    data = data || {};
    const type   = data.type || 'text';
    const isFile = type === 'file';
    return `
<div class="sub-card p-3 mb-2">
    <div class="d-flex align-items-center mb-3 gap-2">
        <span class="sub-num">${idx + 1}</span>
        <span class="small text-muted">小題</span>
        <span class="type-chip ms-1 ${isFile ? 'type-file' : 'type-text'}">${isFile ? '檔案上傳' : '文字作答'}</span>
        <div class="ms-auto d-flex gap-1">
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                    onclick="moveSub(this,-1)" title="上移">
                <i class="bi bi-arrow-up"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                    onclick="moveSub(this,1)" title="下移">
                <i class="bi bi-arrow-down"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2"
                    onclick="deleteSub(this)" title="刪除小題">
                <i class="bi bi-trash3"></i>
            </button>
        </div>
    </div>

    <div class="mb-2">
        <label class="form-label small fw-semibold">題目內容 <span class="text-danger">*</span></label>
        <textarea class="form-control form-control-sm sub-title" rows="3"
                  placeholder="請輸入小題說明文字...">${esc(data.title)}</textarea>
    </div>

    <div class="row g-2 mb-2 align-items-end">
        <div class="col-auto">
            <label class="form-label small fw-semibold">作答類型</label>
            <select class="form-select form-select-sm sub-type" onchange="onTypeChange(this)">
                <option value="text"${type === 'text' ? ' selected' : ''}>文字作答</option>
                <option value="file"${type === 'file' ? ' selected' : ''}>檔案上傳</option>
            </select>
        </div>
        <div class="col sub-accept-wrap"${!isFile ? ' style="display:none"' : ''}>
            <label class="form-label small fw-semibold">允許格式</label>
            <input type="text" class="form-control form-control-sm sub-accept"
                   value="${esc(data.accept || '')}"
                   placeholder=".jpg,.png,.pdf">
        </div>
    </div>

    <div class="mb-2">
        <label class="form-label small fw-semibold">補充說明</label>
        <input type="text" class="form-control form-control-sm sub-desc"
               value="${esc(data.description || '')}"
               placeholder="顯示於題目下方的補充說明（可空白）">
    </div>

    <div>
        <label class="form-label small fw-semibold">題目圖片網址</label>
        <input type="text" class="form-control form-control-sm sub-image"
               value="${esc(data.image_url || '')}"
               placeholder="https://...（可空白）">
    </div>
</div>`;
}

/* ── Template: question card (大題) ── */
function createQuestionCard(data, idx) {
    data = data || {};
    const subsHtml = (data.subs || []).map((s, i) => createSubCard(s, i)).join('');
    return `
<div class="q-card card mb-4">
    <div class="card-header bg-white d-flex align-items-center gap-2 py-2">
        <span class="q-num">${idx + 1}</span>
        <span class="fw-semibold text-primary small">大題</span>
        <div class="ms-auto d-flex gap-1">
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                    onclick="moveQuestion(this,-1)" title="上移">
                <i class="bi bi-arrow-up"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                    onclick="moveQuestion(this,1)" title="下移">
                <i class="bi bi-arrow-down"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2"
                    onclick="deleteQuestion(this)" title="刪除大題">
                <i class="bi bi-trash3"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label fw-semibold">大題標題 <span class="text-danger">*</span></label>
            <input type="text" class="form-control q-title"
                   value="${esc(data.title || '')}" placeholder="例：試算表應用">
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold">大題說明</label>
            <input type="text" class="form-control q-desc"
                   value="${esc(data.description || '')}"
                   placeholder="顯示在大題下方的說明文字（可空白）">
        </div>

        <div class="sub-list mb-3">${subsHtml}</div>

        <button type="button" class="btn btn-outline-primary btn-sm"
                onclick="addSub(this)">
            <i class="bi bi-plus-circle me-1"></i>新增小題
        </button>
    </div>
</div>`;
}

/* ── CRUD ── */
function addQuestion() {
    const c   = document.getElementById('questions-container');
    const idx = c.querySelectorAll('.q-card').length;
    c.insertAdjacentHTML('beforeend', createQuestionCard({}, idx));
    c.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'start' });
    updateCounts();
}

function deleteQuestion(btn) {
    if (!confirm('確定要刪除這個大題（包含所有小題）？')) return;
    btn.closest('.q-card').remove();
    renumber();
    updateCounts();
}

function addSub(btn) {
    const subList = btn.closest('.card-body').querySelector('.sub-list');
    const idx     = subList.querySelectorAll('.sub-card').length;
    subList.insertAdjacentHTML('beforeend', createSubCard({}, idx));
    subList.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    updateCounts();
}

function deleteSub(btn) {
    btn.closest('.sub-card').remove();
    renumber();
    updateCounts();
}

/* ── Move ── */
function moveQuestion(btn, dir) {
    const el  = btn.closest('.q-card');
    const sib = dir === -1 ? el.previousElementSibling : el.nextElementSibling;
    if (!sib || !sib.classList.contains('q-card')) return;
    dir === -1 ? el.parentNode.insertBefore(el, sib)
               : el.parentNode.insertBefore(sib, el);
    renumber();
}

function moveSub(btn, dir) {
    const el  = btn.closest('.sub-card');
    const sib = dir === -1 ? el.previousElementSibling : el.nextElementSibling;
    if (!sib || !sib.classList.contains('sub-card')) return;
    dir === -1 ? el.parentNode.insertBefore(el, sib)
               : el.parentNode.insertBefore(sib, el);
    renumber();
}

/* ── Type toggle ── */
function onTypeChange(sel) {
    const card  = sel.closest('.sub-card');
    const wrap  = card.querySelector('.sub-accept-wrap');
    const chip  = card.querySelector('.type-chip');
    const isFile = sel.value === 'file';
    wrap.style.display   = isFile ? '' : 'none';
    chip.className       = `type-chip ms-1 ${isFile ? 'type-file' : 'type-text'}`;
    chip.textContent     = isFile ? '檔案上傳' : '文字作答';
}

/* ── Renumber all badges after move / delete ── */
function renumber() {
    document.querySelectorAll('.q-card').forEach((qCard, qi) => {
        qCard.querySelector('.q-num').textContent = qi + 1;
        qCard.querySelectorAll('.sub-card').forEach((sCard, si) => {
            sCard.querySelector('.sub-num').textContent = si + 1;
        });
    });
}

/* ── Update summary counts ── */
function updateCounts() {
    const qCards = document.querySelectorAll('.q-card');
    let   sTotal = 0;
    qCards.forEach(c => sTotal += c.querySelectorAll('.sub-card').length);
    document.getElementById('q-count').textContent = qCards.length;
    document.getElementById('s-count').textContent = sTotal;
}

/* ── Collect form → JSON → submit ── */
function collectAndSave() {
    const questions = [];

    for (const [qi, qCard] of [...document.querySelectorAll('.q-card')].entries()) {
        const title = qCard.querySelector('.q-title').value.trim();
        if (!title) {
            alert(`第 ${qi + 1} 大題標題不能為空`);
            qCard.querySelector('.q-title').focus();
            return;
        }

        const subs = [];
        for (const [si, sCard] of [...qCard.querySelectorAll('.sub-card')].entries()) {
            const stitle = sCard.querySelector('.sub-title').value.trim();
            if (!stitle) {
                alert(`第 ${qi + 1} 大題・第 ${si + 1} 小題內容不能為空`);
                sCard.querySelector('.sub-title').focus();
                return;
            }
            const type = sCard.querySelector('.sub-type').value;
            const s = {
                no: si + 1,
                title: stitle,
                type,
                description: sCard.querySelector('.sub-desc').value.trim(),
            };
            if (type === 'file') {
                s.accept = sCard.querySelector('.sub-accept').value.trim() || '*';
            }
            const img = sCard.querySelector('.sub-image').value.trim();
            if (img) s.image_url = img;
            subs.push(s);
        }

        if (!subs.length) {
            alert(`第 ${qi + 1} 大題至少需要一個小題`);
            return;
        }

        questions.push({
            no: qi + 1,
            title,
            description: qCard.querySelector('.q-desc').value.trim(),
            subs,
        });
    }

    if (!questions.length) {
        alert('至少需要一個大題');
        return;
    }

    document.getElementById('questions-json').value = JSON.stringify(questions);
    document.getElementById('save-form').submit();
}

/* ── Init: render existing questions on load ── */
document.addEventListener('DOMContentLoaded', () => {
    const c = document.getElementById('questions-container');
    INIT.forEach((q, i) => c.insertAdjacentHTML('beforeend', createQuestionCard(q, i)));
    updateCounts();
});
</script>
</body>
</html>
