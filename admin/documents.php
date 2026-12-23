<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('viewer');

/* =========================
   DELETE (POST + CSRF only)
========================= */
function delete_document(int $id): bool
{
    $row = db_one('SELECT id, title, theme, newspaper, author, upload_date, file_path FROM uploads WHERE id = ?', [$id]);
    if (!$row) {
        return false;
    }
    db_query('DELETE FROM uploads WHERE id = ?', [$id]);
    foreach (document_files($row['file_path']) as $file) {
        remove_upload_file($file);
    }
    audit('document_delete', $id, 'Deleted “' . $row['title'] . '”', [
        'title' => $row['title'], 'theme' => $row['theme'], 'newspaper' => $row['newspaper'],
        'author' => $row['author'], 'date' => $row['upload_date'], 'files' => document_files($row['file_path']),
    ]);
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!can('editor')) {
        forbidden('Only editors and administrators can delete documents.');
    }
    $ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? [])));
    if (isset($_POST['delete'])) {
        $ids = [(int)$_POST['delete']];
    }
    $deleted = 0;
    foreach ($ids as $id) {
        $deleted += delete_document($id) ? 1 : 0;
    }
    flash($deleted ? 'success' : 'warning', $deleted ? "$deleted document(s) deleted." : 'Nothing was deleted.');
    header('Location: documents.php' . (isset($_POST['return']) ? '?' . preg_replace('/[^\w=&%.+-]/', '', $_POST['return']) : ''));
    exit;
}

/* =========================
   FILTERS
========================= */
$search    = trim((string)($_GET['search'] ?? ''));
$theme     = trim((string)($_GET['theme'] ?? ''));
$newspaper = trim((string)($_GET['newspaper'] ?? ''));
$date      = valid_date($_GET['date'] ?? '') ? $_GET['date'] : '';
$sorts = [
    'newest'    => ['Newest',        'upload_date DESC, id DESC'],
    'oldest'    => ['Oldest',        'upload_date ASC, id ASC'],
    'added'     => ['Recently added', 'id DESC'],
    'newspaper' => ['Newspaper A-Z', 'newspaper ASC, upload_date DESC'],
    'title'     => ['Title A-Z',     'title ASC'],
    'views'     => ['Most viewed',   'views DESC'],
];
$sort = isset($sorts[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'newest';

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(title LIKE ? OR author LIKE ? OR description LIKE ?)';
    $like = '%' . addcslashes($search, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
if ($theme !== '') {
    $where[] = 'theme = ?';
    $params[] = $theme;
}
if ($newspaper !== '') {
    $where[] = 'newspaper = ?';
    $params[] = $newspaper;
}
if ($date !== '') {
    $where[] = 'upload_date = ?';
    $params[] = $date;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);
$orderSql = 'ORDER BY ' . $sorts[$sort][1];

/* =========================
   CSV EXPORT (current filter)
========================= */
if (($_GET['export'] ?? '') === 'csv') {
    audit('export_csv', null, 'Exported ' . db_value("SELECT COUNT(*) FROM uploads $whereSql", $params) . ' document(s) to CSV',
          array_filter(['search' => $search, 'theme' => $theme, 'newspaper' => $newspaper, 'date' => $date]));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ksl-documents-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Nepali text correctly
    fputcsv($out, ['ID', 'Title', 'Theme', 'Newspaper', 'Author', 'Publication date', 'Files', 'Views', 'Description']);
    foreach (db_all("SELECT * FROM uploads $whereSql $orderSql", $params) as $r) {
        fputcsv($out, [$r['id'], $r['title'], $r['theme'], $r['newspaper'], $r['author'], $r['upload_date'],
                       count(document_files($r['file_path'])), $r['views'], $r['description']]);
    }
    exit;
}

/* =========================
   PAGINATION
========================= */
$limit      = 15;
$total      = (int) db_value("SELECT COUNT(*) FROM uploads $whereSql", $params);
$totalPages = max(1, (int) ceil($total / $limit));
$page       = min(max((int)($_GET['page'] ?? 1), 1), $totalPages);
$start      = ($page - 1) * $limit;

$rows = db_all("SELECT * FROM uploads $whereSql $orderSql LIMIT ?, ?", array_merge($params, [$start, $limit]));

$themeOptions = option_list('theme', THEMES);
$paperOptions = option_list('newspaper', NEWSPAPERS);
$returnQuery  = ltrim(query_with([]), '?');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Documents</title>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>

:root{
    --primary:#003871;
    --primary-dark:#002b59;
    --bg:#f4f7fb;
}

*{
    box-sizing:border-box;
    font-family:'Poppins', sans-serif;
}

body{
    margin:0;
    background:var(--bg);
    padding:25px;
}

/* =========================
   PAGE TITLE
========================= */

.page-header{
    margin-bottom:25px;
}

.page-title{
    font-size:32px;
    font-weight:700;
    color:var(--primary);
}

.page-sub{
    color:#666;
    margin-top:5px;
}

/* =========================
   FILTER BOX
========================= */

.filter-box{
    background:white;
    padding:20px;
    border-radius:18px;
    box-shadow:0 5px 20px rgba(0,0,0,0.07);
    margin-bottom:25px;
}

.filter-grid{
    display:grid;
    grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;
    gap:15px;
}

.filter-box input,
.filter-box select{
    width:100%;
    height:48px;
    border:1px solid #d9dfe7;
    border-radius:12px;
    padding:0 14px;
    font-size:14px;
}

.filter-btn{
    background:var(--primary);
    color:white;
    border:none;
    border-radius:12px;
    padding:0 22px;
    font-weight:600;
    cursor:pointer;
}

.filter-btn:hover{
    background:var(--primary-dark);
}

/* =========================
   TABLE
========================= */

.table-wrapper{
    background:white;
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 5px 20px rgba(0,0,0,0.07);
}

table{
    width:100%;
    border-collapse:collapse;
}

thead{
    background:var(--primary);
}

thead th{
    color:white;
    padding:18px 15px;
    font-size:14px;
    font-weight:600;
    text-align:left;
}

tbody td{
    padding:16px 15px;
    border-bottom:1px solid #eef1f5;
    vertical-align:middle;
    font-size:14px;
}

tbody tr:hover{
    background:#f9fbfd;
}

/* =========================
   TITLE COLUMN
========================= */

.doc-title{
    font-weight:600;
    color:#222;
    line-height:1.5;
}

/* =========================
   BADGES
========================= */

.badge{
    padding:7px 12px;
    border-radius:30px;
    font-size:12px;
    font-weight:600;
    display:inline-block;
}

.badge-theme{
    background:#e8f1ff;
    color:#003871;
}

.badge-paper{
    background:#eef8ed;
    color:#1e7d32;
}

/* =========================
   BUTTONS
========================= */

.action-group{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}

.btn{
    padding:8px 14px;
    border-radius:10px;
    text-decoration:none;
    color:white;
    font-size:13px;
    font-weight:600;
    transition:0.2s;
}

.view-btn{
    background:#3498db;
}

.download-btn{
    background:#2ecc71;
}

.delete-btn{
    background:#e74c3c;
}

.btn:hover{
    opacity:0.9;
    color:white;
}

/* =========================
   PAGINATION
========================= */

.pagination{
    display:flex;
    justify-content:center;
    flex-wrap:wrap;
    gap:8px;
    margin-top:25px;
}

.pagination a{
    text-decoration:none;
    padding:10px 14px;
    background:white;
    color:#333;
    border-radius:10px;
    box-shadow:0 2px 8px rgba(0,0,0,0.05);
    font-weight:500;
}

.pagination a.active{
    background:var(--primary);
    color:white;
}

/* =========================
   SELECT2
========================= */

.select2-container .select2-selection--single{
    height:48px !important;
    border-radius:12px !important;
    border:1px solid #d9dfe7 !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:48px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow{
    height:48px !important;
}

/* =========================
   RESPONSIVE
========================= */

@media(max-width:1200px){

    .filter-grid{
        grid-template-columns:1fr 1fr;
    }

}

@media(max-width:768px){

    body{
        padding:15px;
    }

    .filter-grid{
        grid-template-columns:1fr;
    }

    .table-wrapper{
        overflow-x:auto;
    }

    table{
        min-width:1100px;
    }

}


.edit-btn{background:#f0b400;}
button.btn{border:none;cursor:pointer;font-family:inherit;}
.toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 14px;font-size:14px;color:#5f6878;}
.toolbar .actions{display:flex;gap:10px;flex-wrap:wrap;}
.toolbar a,.toolbar button{font-size:13px;}
.alert{padding:12px 16px;border-radius:12px;margin-bottom:14px;font-size:14px;}
.alert-success{background:#e8f7ee;color:#1e7b45;}
.alert-danger{background:#fdecea;color:#b3261e;}
.alert-warning{background:#fff8e1;color:#8a6d00;}
.empty-row td{text-align:center;color:#7a8597;padding:40px;}
.pagination span{padding:8px 6px;color:#7a8597;}
.views{font-size:12px;color:#7a8597;}
</style>
</head>
<body>

<div class="page-header">
    <div class="page-title">📁 Documents Management</div>
    <div class="page-sub">Manage uploaded newspaper archives and digital documents</div>
</div>

<?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>

<!-- FILTER -->
<form method="GET" class="filter-box">
    <div class="filter-grid">
        <input type="text" name="search" placeholder="Search title, author, notes..." value="<?= e($search) ?>">

        <select name="theme" id="theme">
            <option value="">All Themes</option>
            <?php foreach ($themeOptions as $opt): ?>
                <option <?= $theme === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="newspaper" id="newspaper">
            <option value="">All Newspapers</option>
            <?php foreach ($paperOptions as $opt): ?>
                <option <?= $newspaper === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="date" value="<?= e($date) ?>">

        <select name="sort">
            <?php foreach ($sorts as $key => [$label]): ?>
                <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>

        <button class="filter-btn">Filter</button>
    </div>
</form>

<form method="POST" id="bulkForm">
<?= csrf_field() ?>
<input type="hidden" name="return" value="<?= e($returnQuery) ?>">

<div class="toolbar">
    <div><?= number_format($total) ?> document(s)<?= ($search || $theme || $newspaper || $date) ? ' match your filters · <a href="documents.php">clear</a>' : '' ?></div>
    <div class="actions">
        <a class="btn download-btn" href="<?= e(query_with(['export' => 'csv', 'page' => ''])) ?>">⬇ Export CSV</a>
        <?php if (can('editor')): ?>
        <a class="btn view-btn" href="upload.php">＋ Upload</a>
        <button type="submit" class="btn delete-btn" id="bulkDelete" disabled
                onclick="return confirm('Delete the selected documents and their files? This cannot be undone.')">🗑 Delete selected</button>
        <?php endif; ?>
    </div>
</div>

<!-- TABLE -->
<div class="table-wrapper">
<table>
<thead>
<tr>
    <th width="3%"><?php if (can('editor')): ?><input type="checkbox" id="checkAll" aria-label="Select all"><?php endif; ?></th>
    <th width="25%">Title</th>
    <th width="13%">Theme</th>
    <th width="13%">Newspaper</th>
    <th width="12%">Author</th>
    <th width="10%">Date</th>
    <th width="24%">Actions</th>
</tr>
</thead>
<tbody>
<?php if (!$rows): ?>
    <tr class="empty-row"><td colspan="7">No documents found.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $row): ?>
<tr>
    <td><?php if (can('editor')): ?><input type="checkbox" name="ids[]" value="<?= (int)$row['id'] ?>" class="row-check" aria-label="Select"><?php endif; ?></td>
    <td>
        <div class="doc-title"><?= e($row['title']) ?></div>
        <div class="views"><?= count(document_files($row['file_path'])) ?> file(s) · <?= number_format((int)$row['views']) ?> views ·
            <span title="Text search inside the scan">text: <?= e(OCR_STATUSES[$row['ocr_status']] ?? $row['ocr_status']) ?></span>
            · <?= can('admin') ? '<a href="log.php?doc=' . (int)$row['id'] . '">history</a>' : '' ?></div>
    </td>
    <td><?= $row['theme'] ? '<span class="badge badge-theme">' . e($row['theme']) . '</span>' : '—' ?></td>
    <td><?= $row['newspaper'] ? '<span class="badge badge-paper">' . e($row['newspaper']) . '</span>' : '—' ?></td>
    <td><?= $row['author'] ? e($row['author']) : '<span style="color:#999;">Not Added</span>' ?></td>
    <td><?= e($row['upload_date']) ?></td>
    <td>
        <div class="action-group">
            <a class="btn view-btn" href="admin_view.php?id=<?= (int)$row['id'] ?>" target="_blank" rel="noopener">View</a>
            <?php if (can('editor')): ?><a class="btn edit-btn" href="edit.php?id=<?= (int)$row['id'] ?>">Edit</a><?php endif; ?>
            <a class="btn download-btn" href="download.php?id=<?= (int)$row['id'] ?>">Download</a>
            <?php if (can('editor')): ?>
            <button type="submit" class="btn delete-btn" name="delete" value="<?= (int)$row['id'] ?>"
                    onclick="return confirm('Delete “<?= e(addslashes($row['title'])) ?>” and its files?')">Delete</button>
            <?php endif; ?>
        </div>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</form>

<!-- PAGINATION -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?><a href="<?= e(query_with(['page' => $page - 1])) ?>">← Prev</a><?php endif; ?>
    <?php foreach (page_window($page, $totalPages) as $p): ?>
        <?php if ($p === '…'): ?><span>…</span>
        <?php else: ?><a class="<?= $p === $page ? 'active' : '' ?>" href="<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a><?php endif; ?>
    <?php endforeach; ?>
    <?php if ($page < $totalPages): ?><a href="<?= e(query_with(['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
</div>
<?php endif; ?>

<script>
$('#theme').select2({ placeholder: 'Search Theme...', allowClear: true, width: '100%' });
$('#newspaper').select2({ placeholder: 'Search Newspaper...', allowClear: true, width: '100%' });

(function () {
    var all = document.getElementById('checkAll'),
        boxes = document.querySelectorAll('.row-check'),
        bulk = document.getElementById('bulkDelete');
    if (!bulk) return;
    function sync() {
        var n = Array.prototype.filter.call(boxes, function (b) { return b.checked; }).length;
        bulk.disabled = n === 0;
        bulk.textContent = n ? '🗑 Delete selected (' + n + ')' : '🗑 Delete selected';
    }
    all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
    boxes.forEach(function (b) { b.addEventListener('change', sync); });
})();
</script>

</body>
</html>
