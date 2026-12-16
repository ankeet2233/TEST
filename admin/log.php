<?php
/* Activity log (administrators only). */
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('admin');

$userId = (int)($_GET['user'] ?? 0);
$action = isset(AUDIT_ACTIONS[$_GET['action'] ?? '']) ? $_GET['action'] : '';
$docId  = (int)($_GET['doc'] ?? 0);
$from   = valid_date($_GET['from'] ?? '') ? $_GET['from'] : '';
$to     = valid_date($_GET['to'] ?? '') ? $_GET['to'] : '';
$q      = trim((string)($_GET['q'] ?? ''));

$where = ['1=1'];
$params = [];
if ($userId) { $where[] = 'user_id = ?'; $params[] = $userId; }
if ($action) { $where[] = 'action = ?'; $params[] = $action; }
if ($docId)  { $where[] = 'document_id = ?'; $params[] = $docId; }
if ($from)   { $where[] = 'created_at >= ?'; $params[] = $from . ' 00:00:00'; }
if ($to)     { $where[] = 'created_at <= ?'; $params[] = $to . ' 23:59:59'; }
if ($q !== '') {
    $where[] = '(summary LIKE ? OR username LIKE ? OR ip LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ksl-activity-log-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Time', 'User', 'Action', 'Document ID', 'Summary', 'Details', 'IP']);
    foreach (db_all("SELECT * FROM audit_log $whereSql ORDER BY id DESC", $params) as $r) {
        fputcsv($out, [$r['created_at'], $r['username'], AUDIT_ACTIONS[$r['action']] ?? $r['action'], $r['document_id'], $r['summary'], $r['details'], $r['ip']]);
    }
    exit;
}

$limit = 50;
$total = (int) db_value("SELECT COUNT(*) FROM audit_log $whereSql", $params);
$pages = max(1, (int)ceil($total / $limit));
$page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$rows  = db_all("SELECT * FROM audit_log $whereSql ORDER BY id DESC LIMIT ?, ?", array_merge($params, [($page - 1) * $limit, $limit]));

$staff = db_all('SELECT DISTINCT user_id, username FROM audit_log WHERE user_id IS NOT NULL ORDER BY username');
$icons = ['login' => '🔑', 'login_failed' => '⛔', 'logout' => '🚪', 'document_upload' => '📤', 'document_edit' => '✏️',
          'document_delete' => '🗑', 'ocr_run' => '📝', 'ocr_edit' => '📝', 'export_csv' => '⬇', 'user_create' => '👤',
          'user_update' => '👤', 'user_delete' => '👤', 'password_change' => '🔒'];

$title = 'Activity Log';
include __DIR__ . '/partials/head.php';
?>
<div class="page-header">
    <div class="page-title">🧾 Activity Log</div>
    <div class="page-sub">Who uploaded, edited or deleted what, and every sign-in</div>
</div>

<div class="upload-card">
    <form method="get" class="filters">
        <div><label for="fu">Staff member</label>
            <select id="fu" name="user"><option value="">Everyone</option>
                <?php foreach ($staff as $s): ?><option value="<?= (int)$s['user_id'] ?>" <?= $userId === (int)$s['user_id'] ? 'selected' : '' ?>><?= e($s['username']) ?></option><?php endforeach; ?>
            </select></div>
        <div><label for="fa">Action</label>
            <select id="fa" name="action"><option value="">All actions</option>
                <?php foreach (AUDIT_ACTIONS as $k => $l): ?><option value="<?= e($k) ?>" <?= $action === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select></div>
        <div><label for="ff">From</label><input id="ff" type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
        <div><label for="ft">To</label><input id="ft" type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
        <div><label for="fq">Search</label><input id="fq" name="q" class="form-control" placeholder="Title, user, IP…" value="<?= e($q) ?>"></div>
        <div style="display:flex;gap:8px"><button class="small-btn" style="height:42px;flex:1">Filter</button>
            <a class="small-btn light" style="height:42px;display:flex;align-items:center;text-decoration:none" href="<?= e(query_with(['export' => 'csv', 'page' => ''])) ?>">CSV</a></div>
    </form>
    <?php if ($docId): ?><p class="muted">Showing the history of document #<?= $docId ?> · <a href="log.php">show everything</a></p><?php endif; ?>
    <p class="muted"><?= number_format($total) ?> entr<?= $total === 1 ? 'y' : 'ies' ?></p>

    <div class="table-scroll">
    <table class="data-table">
        <thead><tr><th style="width:150px">When</th><th style="width:130px">Who</th><th>What</th><th style="width:120px">IP</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="4" class="muted" style="text-align:center;padding:30px">No activity matches these filters.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): $details = $r['details'] ? json_decode($r['details'], true) : null; ?>
            <tr>
                <td><?= e(date('j M Y', strtotime($r['created_at']))) ?><div class="muted"><?= e(date('H:i:s', strtotime($r['created_at']))) ?></div></td>
                <td><?= $r['user_id'] ? '<a href="?user=' . (int)$r['user_id'] . '">' . e($r['username']) . '</a>' : e($r['username']) ?></td>
                <td>
                    <?= $icons[$r['action']] ?? '•' ?> <strong><?= e(AUDIT_ACTIONS[$r['action']] ?? $r['action']) ?></strong>
                    <?php if ($r['summary']): ?><div><?= e($r['summary']) ?></div><?php endif; ?>
                    <?php if ($r['document_id']): ?>
                        <div class="muted">Document #<?= (int)$r['document_id'] ?> ·
                            <a href="?doc=<?= (int)$r['document_id'] ?>">history</a>
                            <?php if ($r['action'] !== 'document_delete'): ?> · <a href="admin_view.php?id=<?= (int)$r['document_id'] ?>" target="_blank" rel="noopener">open</a><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($details): ?>
                        <details class="details-json"><summary>Details</summary><pre><?= e(json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre></details>
                    <?php endif; ?>
                </td>
                <td class="muted"><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php if ($pages > 1): ?>
    <div class="pager">
        <?php foreach (page_window($page, $pages) as $p): ?>
            <?php if ($p === '…'): ?><span>…</span><?php else: ?><a class="<?= $p === $page ? 'active' : '' ?>" href="<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a><?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
