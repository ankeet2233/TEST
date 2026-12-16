<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('viewer');

$username = $me['username'];

/* Only these pages may be loaded in the content frame */
/* Only these pages may be loaded in the content frame; each needs a minimum role */
$allPages = [
    'dashboard' => ['Dashboard',        'fa-home',        'viewer'],
    'upload'    => ['Upload Documents', 'fa-upload',      'editor'],
    'documents' => ['Documents',        'fa-folder-open', 'viewer'],
    'users'     => ['Staff Accounts',   'fa-users',       'admin'],
    'log'       => ['Activity Log',     'fa-list-check',  'admin'],
    'account'   => ['My Account',       'fa-user-gear',   'viewer'],
];
$pages = array_filter($allPages, fn($p) => can($p[2]));
$current = $_GET['content'] ?? 'dashboard';
if (!isset($pages[$current])) {
    $current = 'dashboard';
}

if ($current === 'dashboard') {
    $totalDocs    = (int) db_value('SELECT COUNT(*) FROM uploads');
    $totalThemes  = (int) db_value("SELECT COUNT(DISTINCT theme) FROM uploads WHERE theme IS NOT NULL AND theme <> ''");
    $totalPapers  = (int) db_value("SELECT COUNT(DISTINCT newspaper) FROM uploads WHERE newspaper IS NOT NULL AND newspaper <> ''");
    $totalAuthors = (int) db_value("SELECT COUNT(DISTINCT author) FROM uploads WHERE author IS NOT NULL AND author <> ''");
    $totalViews   = (int) db_value('SELECT COALESCE(SUM(views),0) FROM uploads');
    $thisMonth    = (int) db_value('SELECT COUNT(*) FROM uploads WHERE created_at >= DATE_FORMAT(CURDATE(), "%Y-%m-01")');

    $topThemes = db_all("SELECT theme, COUNT(*) AS total FROM uploads WHERE theme IS NOT NULL AND theme <> '' GROUP BY theme ORDER BY total DESC LIMIT 5");
    $topPapers = db_all("SELECT newspaper, COUNT(*) AS total FROM uploads WHERE newspaper IS NOT NULL AND newspaper <> '' GROUP BY newspaper ORDER BY total DESC LIMIT 5");
    $recent    = db_all('SELECT id, title, created_at FROM uploads ORDER BY id DESC LIMIT 6');
    $popular   = db_all('SELECT id, title, views FROM uploads WHERE views > 0 ORDER BY views DESC LIMIT 6');

    /* OCR queue */
    $ocrCounts = [];
    foreach (db_all('SELECT ocr_status, COUNT(*) AS c FROM uploads GROUP BY ocr_status') as $r) {
        $ocrCounts[$r['ocr_status']] = (int)$r['c'];
    }
    $ocrReady = ocr_available();

    /* Latest staff activity (admins only) */
    $activity = can('admin') ? db_all('SELECT username, action, summary, created_at FROM audit_log ORDER BY id DESC LIMIT 8') : [];

    /* Documents per publication month, last 12 months (for the chart) */
    $monthly = [];
    for ($i = 11; $i >= 0; $i--) {
        $monthly[date('Y-m', strtotime("first day of -$i month"))] = 0;
    }
    foreach (db_all('SELECT DATE_FORMAT(upload_date, "%Y-%m") AS m, COUNT(*) AS c FROM uploads
                     WHERE upload_date >= DATE_SUB(DATE_FORMAT(CURDATE(), "%Y-%m-01"), INTERVAL 11 MONTH)
                     GROUP BY m') as $r) {
        if (isset($monthly[$r['m']])) {
            $monthly[$r['m']] = (int)$r['c'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title><?= e($pages[$current][0]) ?> – KSL Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>

/* =========================
   RESET
========================= */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins', sans-serif;
}

body{
    display:flex;
    height:100vh;
    overflow:hidden;
    background:#f4f7fb;
}

/* =========================
   SIDEBAR
========================= */

.sidebar{
    width:250px;
    background:#003871;
    color:white;
    padding:20px;
    display:flex;
    flex-direction:column;
}

.logo{
    text-align:center;
    margin-bottom:25px;
}

.logo img{
    width:70px;
    margin-bottom:10px;
}

.logo h2{
    font-size:18px;
    font-weight:700;
}

.user-box{
    background:rgba(255,255,255,0.1);
    padding:12px;
    border-radius:12px;
    margin-bottom:25px;
    text-align:center;
    font-size:14px;
}

.sidebar a{
    color:white;
    text-decoration:none;
    padding:14px 16px;
    border-radius:12px;
    margin-bottom:10px;
    display:flex;
    align-items:center;
    gap:12px;
    transition:0.3s;
    font-size:14px;
    font-weight:500;
}

.sidebar a:hover{
    background:rgba(255,255,255,0.12);
    transform:translateX(4px);
}

/* =========================
   MAIN
========================= */

.main-content{
    flex:1;
    display:flex;
    flex-direction:column;
    overflow:hidden;
}

/* =========================
   TOPBAR
========================= */

.topbar{
    background:white;
    padding:18px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.top-title{
    font-size:20px;
    font-weight:700;
    color:#003871;
}

.logout{
    background:#e74c3c;
    color:white;
    text-decoration:none;
    padding:10px 18px;
    border-radius:10px;
    font-size:14px;
    font-weight:600;
}

/* =========================
   CONTENT
========================= */

.content{
    padding:25px;
    overflow:auto;
    flex:1;
}

/* =========================
   DASHBOARD CARDS
========================= */

.dashboard-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:20px;
    margin-bottom:25px;
}

.stat-card{
    background:white;
    padding:22px;
    border-radius:18px;
    box-shadow:0 5px 18px rgba(0,0,0,0.06);
    position:relative;
    overflow:hidden;
}

.stat-card::before{
    content:'';
    position:absolute;
    top:0;
    left:0;
    width:5px;
    height:100%;
    background:#003871;
}

.stat-icon{
    font-size:30px;
    color:#003871;
    margin-bottom:12px;
}

.stat-number{
    font-size:30px;
    font-weight:700;
    color:#111;
}

.stat-label{
    color:#666;
    margin-top:4px;
    font-size:14px;
}

/* =========================
   TABLE SECTION
========================= */

.table-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.table-card{
    background:white;
    border-radius:18px;
    padding:22px;
    box-shadow:0 5px 18px rgba(0,0,0,0.06);
}

.table-title{
    font-size:18px;
    font-weight:700;
    margin-bottom:18px;
    color:#003871;
}

.table-list{
    width:100%;
}

.table-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:12px 0;
    border-bottom:1px solid #eef1f5;
}

.table-row:last-child{
    border-bottom:none;
}

.badge{
    background:#003871;
    color:white;
    padding:5px 10px;
    border-radius:30px;
    font-size:12px;
    font-weight:600;
}

/* =========================
   IFRAME
========================= */

iframe{
    width:100%;
    height:100%;
    border:none;
    border-radius:18px;
    background:white;
}

/* =========================
   MOBILE
========================= */

@media(max-width:900px){

    .table-grid{
        grid-template-columns:1fr;
    }

}

@media(max-width:768px){

    body{
        flex-direction:column;
    }

    .sidebar{
        width:100%;
        height:auto;
    }

    .main-content{
        height:auto;
    }

}


.sidebar a.active{background:rgba(255,255,255,0.18);}
.sidebar .spacer{flex:1;}
.stat-sub{font-size:12px;color:#7a8597;margin-top:4px;}
.chart-card{background:white;border-radius:18px;box-shadow:0 5px 18px rgba(0,0,0,0.06);padding:22px;margin-bottom:25px;}
.recent-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #eef1f6;font-size:14px;}
.recent-row a{color:#003871;text-decoration:none;font-weight:500;}
.recent-row span{color:#7a8597;font-size:12px;white-space:nowrap;}
.empty{color:#7a8597;font-size:14px;padding:10px 0;}
.ocr-stats{display:flex;flex-wrap:wrap;gap:8px;margin:6px 0 12px;}
.ocr-pill{font-size:13px;padding:6px 12px;border-radius:20px;background:#eef1f6;color:#5f6878;}
.ocr-done{background:#e8f7ee;color:#1e7b45;}
.ocr-manual{background:#efe7fa;color:#6a1b9a;}
.ocr-failed{background:#fdecea;color:#b3261e;}
.ocr-empty{background:#fff8e1;color:#8a6d00;}
.ocr-run{background:#003871;color:#fff;border:none;border-radius:10px;padding:10px 16px;font-weight:600;cursor:pointer;font-family:inherit;}
.ocr-run[disabled]{opacity:.6;cursor:wait;}
.ocr-progress{height:8px;background:#eef1f6;border-radius:6px;overflow:hidden;margin-top:12px;}
.ocr-progress div{height:100%;width:0;background:#1e7b45;transition:width .3s;}
.menu-btn{display:none;background:none;border:none;font-size:22px;color:#003871;cursor:pointer;}
@media(max-width:900px){
    body{flex-direction:column;height:auto;overflow:auto;}
    .sidebar{width:100%;display:none;}
    .sidebar.open{display:flex;}
    .menu-btn{display:inline-block;}
    .main-content{overflow:visible;}
    .content iframe{height:80vh;}
}
</style>

</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar" id="sidebar">
    <div class="logo">
        <img src="logo/ksl_logo1.png" alt="KSL logo">
        <h2>KSL Admin Panel</h2>
    </div>
    <div class="user-box">👤 <?= e($username) ?><div style="margin-top:6px"><?= role_badge($me['role']) ?></div></div>

    <?php foreach ($pages as $key => [$label, $icon]): ?>
        <a href="?content=<?= e($key) ?>" class="<?= $current === $key ? 'active' : '' ?>">
            <i class="fa <?= e($icon) ?>"></i> <?= e($label) ?>
        </a>
    <?php endforeach; ?>

    <div class="spacer"></div>
    <a href="../index.php" target="_blank" rel="noopener"><i class="fa fa-globe"></i> View Public Site</a>
</nav>

<!-- MAIN -->
<div class="main-content">
    <div class="topbar">
        <div style="display:flex;align-items:center;gap:12px;">
            <button class="menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menu"><i class="fa fa-bars"></i></button>
            <div class="top-title"><?= e($pages[$current][0]) ?></div>
        </div>
        <a href="logout.php" class="logout"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="content">
<?php if ($current === 'dashboard'): ?>
        <div class="dashboard-grid">
            <?php foreach ([
                ['fa-folder', $totalDocs, 'Total Documents', "$thisMonth added this month"],
                ['fa-layer-group', $totalThemes, 'Themes', ''],
                ['fa-newspaper', $totalPapers, 'Newspapers', ''],
                ['fa-user', $totalAuthors, 'Authors', ''],
                ['fa-eye', $totalViews, 'Total Views', 'public document views'],
            ] as [$icon, $num, $label, $sub]): ?>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa <?= $icon ?>"></i></div>
                <div class="stat-number"><?= number_format($num) ?></div>
                <div class="stat-label"><?= e($label) ?></div>
                <?php if ($sub): ?><div class="stat-sub"><?= e($sub) ?></div><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="chart-card ocr-card">
            <div class="table-title">📝 Text search inside scans (OCR)</div>
            <?php if (!$ocrReady): ?>
                <p class="empty">OCR is <strong>not installed</strong> on this server, so scans cannot be searched by their contents yet. Install Tesseract (see the README), then documents waiting below are processed automatically.</p>
            <?php endif; ?>
            <div class="ocr-stats">
                <?php foreach (OCR_STATUSES as $k => $label): ?>
                    <span class="ocr-pill ocr-<?= e($k) ?>"><?= e($label) ?>: <strong id="ocr-count-<?= e($k) ?>"><?= (int)($ocrCounts[$k] ?? 0) ?></strong></span>
                <?php endforeach; ?>
            </div>
            <?php if ($ocrReady && can('editor') && ($ocrCounts['pending'] ?? 0) > 0): ?>
                <button type="button" class="ocr-run" id="ocrRun">▶ Read text of <?= (int)$ocrCounts['pending'] ?> waiting document(s) now</button>
                <div class="ocr-progress" id="ocrProgress" hidden><div></div></div>
                <div class="empty" id="ocrMsg"></div>
                <input type="hidden" id="csrf" value="<?= e(csrf_token()) ?>">
            <?php endif; ?>
        </div>

        <div class="chart-card">
            <div class="table-title">📈 Documents by publication month (last 12 months)</div>
            <canvas id="monthlyChart" height="90" aria-label="Documents per month chart" role="img"></canvas>
        </div>

        <div class="table-grid">
            <?php foreach ([
                ['📚 Top Themes', $topThemes, 'theme'],
                ['📰 Top Newspapers', $topPapers, 'newspaper'],
            ] as [$title, $list, $col]): ?>
            <div class="table-card">
                <div class="table-title"><?= $title ?></div>
                <div class="table-list">
                    <?php foreach ($list as $item): ?>
                        <div class="table-row">
                            <div><?= e($item[$col]) ?></div>
                            <div class="badge"><?= (int)$item['total'] ?></div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$list): ?><div class="empty">No data yet.</div><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="table-card">
                <div class="table-title">🕒 Recently Uploaded</div>
                <?php foreach ($recent as $r): ?>
                    <div class="recent-row">
                        <a href="admin_view.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a>
                        <span><?= e(date('j M Y', strtotime($r['created_at']))) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$recent): ?><div class="empty">Nothing uploaded yet.</div><?php endif; ?>
            </div>

            <div class="table-card">
                <div class="table-title">🔥 Most Viewed</div>
                <?php foreach ($popular as $r): ?>
                    <div class="recent-row">
                        <a href="../view.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a>
                        <span><?= number_format((int)$r['views']) ?> views</span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$popular): ?><div class="empty">No views recorded yet.</div><?php endif; ?>
            </div>

            <?php if (can('admin')): ?>
            <div class="table-card">
                <div class="table-title">🧾 Latest Staff Activity <a href="?content=log" style="font-size:12px;margin-left:8px">see all →</a></div>
                <?php foreach ($activity as $a): ?>
                    <div class="recent-row">
                        <div><strong><?= e($a['username']) ?></strong> · <?= e($a['summary'] ?: (AUDIT_ACTIONS[$a['action']] ?? $a['action'])) ?></div>
                        <span><?= e(date('j M, H:i', strtotime($a['created_at']))) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$activity): ?><div class="empty">No activity yet.</div><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <script>
        /* Process the OCR queue one document at a time, with progress */
        (function () {
            var btn = document.getElementById('ocrRun');
            if (!btn) return;
            btn.addEventListener('click', function () {
                btn.disabled = true;
                var bar = document.getElementById('ocrProgress'), msg = document.getElementById('ocrMsg');
                bar.hidden = false;
                fetch('ocr.php?pending=1', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (q) {
                    var ids = q.ids, done = 0, ok = 0;
                    function next() {
                        if (!ids.length) {
                            msg.textContent = '✔ Finished: ' + ok + ' of ' + done + ' document(s) now have searchable text.';
                            btn.textContent = 'Done'; setTimeout(function () { location.reload(); }, 1500);
                            return;
                        }
                        var id = ids.shift();
                        msg.textContent = 'Reading document #' + id + '… (' + (done + 1) + ' of ' + (done + ids.length + 1) + ')';
                        var fd = new FormData(); fd.append('id', id); fd.append('csrf', document.getElementById('csrf').value);
                        fetch('ocr.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                            .then(function (r) { return r.json(); })
                            .then(function (j) { if (j.status === 'done') ok++; })
                            .catch(function () {})
                            .finally(function () {
                                done++;
                                bar.firstElementChild.style.width = Math.round(100 * done / (done + ids.length)) + '%';
                                next();
                            });
                    }
                    next();
                });
            });
        })();
        </script>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
        <script>
        (function () {
            var data = <?= json_encode($monthly, JSON_HEX_TAG) ?>;
            if (typeof Chart === 'undefined') return;
            new Chart(document.getElementById('monthlyChart'), {
                type: 'bar',
                data: {
                    labels: Object.keys(data).map(function (m) {
                        var d = new Date(m + '-01T00:00:00');
                        return d.toLocaleString('en', { month: 'short', year: '2-digit' });
                    }),
                    datasets: [{ label: 'Documents', data: Object.values(data), backgroundColor: '#003871', borderRadius: 6 }]
                },
                options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        })();
        </script>
<?php else: ?>
        <iframe src="<?= e($current) ?>.php" title="<?= e($pages[$current][0]) ?>"></iframe>
<?php endif; ?>
    </div>
</div>

</body>
</html>
