<?php
session_start();
require_once("../conn.php");

/* =========================
   SESSION CHECK
========================= */
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

/* =========================
   DELETE
========================= */
if (isset($_GET['delete'])) {

    $id = intval($_GET['delete']);

    $q = $conn->query("SELECT file_path FROM uploads WHERE id=$id");
    $row = $q->fetch_assoc();

    if ($row) {

        $files = explode(",", $row['file_path']);

        foreach ($files as $file) {

            $file = trim($file);

            $path = "../uploads/" . $file;

            if (!empty($file) && file_exists($path)) {
                unlink($path);
            }
        }

        $conn->query("DELETE FROM uploads WHERE id=$id");
    }

    header("Location: documents.php");
    exit();
}

/* =========================
   FILTERS
========================= */
$search = $conn->real_escape_string($_GET['search'] ?? '');
$theme = $conn->real_escape_string($_GET['theme'] ?? '');
$newspaper = $conn->real_escape_string($_GET['newspaper'] ?? '');
$date = $conn->real_escape_string($_GET['date'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

/* =========================
   PAGINATION
========================= */
$limit = 15;

$page = max((int)($_GET['page'] ?? 1), 1);

$start = ($page - 1) * $limit;

/* =========================
   WHERE
========================= */
$where = "WHERE 1=1";

if ($search) {
    $where .= " AND title LIKE '%$search%'";
}

if ($theme) {
    $where .= " AND theme = '$theme'";
}

if ($newspaper) {
    $where .= " AND newspaper = '$newspaper'";
}

if ($date) {
    $where .= " AND upload_date = '$date'";
}

/* =========================
   SORT
========================= */
$order = "ORDER BY upload_date DESC";

if ($sort == "oldest") {
    $order = "ORDER BY upload_date ASC";
}

if ($sort == "newspaper") {
    $order = "ORDER BY newspaper ASC";
}

/* =========================
   TOTAL
========================= */
$totalQuery = $conn->query("SELECT COUNT(*) as total FROM uploads $where");

$totalRow = $totalQuery->fetch_assoc();

$totalPages = ceil($totalRow['total'] / $limit);

/* =========================
   DATA
========================= */
$sql = "SELECT * FROM uploads $where $order LIMIT $start,$limit";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Documents</title>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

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

</style>

</head>

<body>

<!-- PAGE HEADER -->
<div class="page-header">

    <div class="page-title">
        📁 Documents Management
    </div>

    <div class="page-sub">
        Manage uploaded newspaper archives and digital documents
    </div>

</div>

<!-- FILTER -->
<form method="GET" class="filter-box">

    <div class="filter-grid">

        <input 
            type="text"
            name="search"
            placeholder="Search document title..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <select name="theme" id="theme">

            <option value="">All Themes</option>

            <option <?= ($theme=='Aged People')?'selected':'' ?>>
                Aged People
            </option>

            <option <?= ($theme=='Agriculture')?'selected':'' ?>>
                Agriculture
            </option>

            <option <?= ($theme=='Abortion')?'selected':'' ?>>
                Abortion
            </option>

            <option <?= ($theme=='Business & Trade')?'selected':'' ?>>
                Business & Trade
            </option>

            <option <?= ($theme=='Human Rights')?'selected':'' ?>>
                Human Rights
            </option>

        </select>

        <select name="newspaper">

            <option value="">All Newspaper</option>

            <option <?= ($newspaper=='Kantipur')?'selected':'' ?>>
                Kantipur
            </option>

            <option <?= ($newspaper=='Nagarik')?'selected':'' ?>>
                Nagarik
            </option>

            <option <?= ($newspaper=='Gorkhapatra')?'selected':'' ?>>
                Gorkhapatra
            </option>

            <option <?= ($newspaper=='Kathmandu Post')?'selected':'' ?>>
                Kathmandu Post
            </option>

        </select>

        <input type="date" name="date" value="<?= $date ?>">

        <select name="sort">

            <option value="newest" <?= ($sort=='newest')?'selected':'' ?>>
                Newest
            </option>

            <option value="oldest" <?= ($sort=='oldest')?'selected':'' ?>>
                Oldest
            </option>

            <option value="newspaper" <?= ($sort=='newspaper')?'selected':'' ?>>
                Newspaper A-Z
            </option>

        </select>

        <button class="filter-btn">
            Filter
        </button>

    </div>

</form>

<!-- TABLE -->
<div class="table-wrapper">

<table>

<thead>

<tr>
    <th width="24%">Title</th>
    <th width="14%">Theme</th>
    <th width="14%">Newspaper</th>
    <th width="14%">Author</th>
    <th width="12%">Date</th>
    <th width="22%">Actions</th>
</tr>

</thead>

<tbody>

<?php while($row = $result->fetch_assoc()): ?>

<tr>

    <!-- TITLE -->
    <td>
        <div class="doc-title">
            <?= htmlspecialchars($row['title']) ?>
        </div>
    </td>

    <!-- THEME -->
    <td>

        <?php if(!empty($row['theme'])): ?>

            <span class="badge badge-theme">
                <?= htmlspecialchars($row['theme']) ?>
            </span>

        <?php else: ?>

            —

        <?php endif; ?>

    </td>

    <!-- NEWSPAPER -->
    <td>

        <?php if(!empty($row['newspaper'])): ?>

            <span class="badge badge-paper">
                <?= htmlspecialchars($row['newspaper']) ?>
            </span>

        <?php else: ?>

            —

        <?php endif; ?>

    </td>

    <!-- AUTHOR -->
    <td>

        <?php if(!empty($row['author'])): ?>

            <?= htmlspecialchars($row['author']) ?>

        <?php else: ?>

            <span style="color:#999;">Not Added</span>

        <?php endif; ?>

    </td>

    <!-- DATE -->
    <td>
        <?= htmlspecialchars($row['upload_date']) ?>
    </td>

    <!-- ACTIONS -->
    <td>

        <div class="action-group">

            <a 
                class="btn view-btn"
                href="admin_view.php?id=<?= $row['id'] ?>"
                target="_blank"
            >
                View
            </a>

            <a 
                class="btn download-btn"
                href="download.php?id=<?= $row['id'] ?>"
            >
                Download
            </a>

            <a 
                class="btn delete-btn"
                href="documents.php?delete=<?= $row['id'] ?>"
                onclick="return confirm('Delete this document?')"
            >
                Delete
            </a>

        </div>

    </td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

<!-- PAGINATION -->
<div class="pagination">

<?php if($page > 1): ?>

<a href="?page=<?= $page-1 ?>&search=<?= $search ?>&theme=<?= $theme ?>&newspaper=<?= $newspaper ?>&date=<?= $date ?>&sort=<?= $sort ?>">
    ← Prev
</a>

<?php endif; ?>

<?php for($i=1; $i<=$totalPages; $i++): ?>

<a 
class="<?= ($i==$page)?'active':'' ?>" 
href="?page=<?= $i ?>&search=<?= $search ?>&theme=<?= $theme ?>&newspaper=<?= $newspaper ?>&date=<?= $date ?>&sort=<?= $sort ?>">
<?= $i ?>
</a>

<?php endfor; ?>

<?php if($page < $totalPages): ?>

<a href="?page=<?= $page+1 ?>&search=<?= $search ?>&theme=<?= $theme ?>&newspaper=<?= $newspaper ?>&date=<?= $date ?>&sort=<?= $sort ?>">
    Next →
</a>

<?php endif; ?>

</div>

<script>

$('#theme').select2({
    placeholder: "Search Theme...",
    allowClear: true,
    width: '100%'
});

</script>

</body>
</html>