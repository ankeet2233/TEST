<?php
require_once("conn.php");

/* =========================
   FILTERS (SECURE)
========================= */
$search = mysqli_real_escape_string($conn, $_GET['search'] ?? '');
$theme = mysqli_real_escape_string($conn, $_GET['theme'] ?? '');
$newspaper = mysqli_real_escape_string($conn, $_GET['newspaper'] ?? '');
$date = mysqli_real_escape_string($conn, $_GET['date'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

/* =========================
   PAGINATION
========================= */
$limit = 16;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

/* =========================
   WHERE
========================= */
$where = "WHERE 1=1";

if (!empty($search)) {
    $where .= " AND title LIKE '%$search%'";
}
if (!empty($theme)) {
    $where .= " AND theme = '$theme'";
}
if (!empty($newspaper)) {
    $where .= " AND newspaper = '$newspaper'";
}
if (!empty($date)) {
    $where .= " AND upload_date = '$date'";
}

/* =========================
   SORT
========================= */
$order = "ORDER BY upload_date DESC";

if ($sort == "oldest") {
    $order = "ORDER BY upload_date ASC";
}

if ($sort == "title") {
    $order = "ORDER BY title ASC";
}

/* =========================
   TOTAL
========================= */
$totalQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM uploads $where");
$totalRow = mysqli_fetch_assoc($totalQuery);
$totalPages = ceil($totalRow['total'] / $limit);

/* =========================
   DATA
========================= */
$sql = "SELECT * FROM uploads $where $order LIMIT $start, $limit";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>KSL Library Portal</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:#f3f5f9;
    font-family: 'Segoe UI', sans-serif;
}

/* =========================
   TOP BAR
========================= */

.top-strip{
    background:#003871;
    color:white;
    font-size:13px;
    padding:8px 0;
}

.top-strip a{
    color:#fff;
    text-decoration:none;
    font-weight:500;
}

/* =========================
   MAIN HEADER
========================= */

.main-header{
    background:white;
    border-radius:18px;
    padding:20px;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
    margin-top:20px;
}

.logo-box{
    width:70px;
    height:70px;
    border-radius:50%;
    overflow:hidden;
    border:3px solid #003871;
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
}

.logo-box img{
    width:100%;
    height:100%;
    object-fit:contain;
}

.portal-title{
    font-size:28px;
    font-weight:700;
    color:#003871;
}

.portal-sub{
    color:#666;
    font-size:14px;
}

/* =========================
   INFO TEXT
========================= */

.info-text{
    text-align:center;
    color:#666;
    margin-top:15px;
    font-size:14px;
}

/* =========================
   FILTER SECTION
========================= */

.filter-box{
    background:white;
    border-radius:18px;
    padding:18px;
    margin-top:20px;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
}

.form-control,
.form-select{
    border-radius:12px;
    height:48px;
    border:1px solid #d8dce5;
}

.search-btn{
    background:#003871;
    color:white;
    border:none;
    border-radius:12px;
    height:48px;
    font-weight:600;
}

.search-btn:hover{
    background:#002b59;
}

/* =========================
   CARD DESIGN
========================= */

.news-card{
    background:white;
    border-radius:24px;
    padding:14px;
    box-shadow:0 8px 25px rgba(0,0,0,0.08);
    transition:0.3s;
    height:100%;
}

.news-card:hover{
    transform:translateY(-5px);
}

.news-image{
    width:100%;
    height:230px;
    border-radius:18px;
    overflow:hidden;
    background:#eef2f7;
    border:2px solid #edf1f7;
}

.news-image img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.news-title{
    font-size:16px;
    font-weight:700;
    margin-top:14px;
    color:#111;
    line-height:1.5;

    /* ONLY 2 LINES */
    display:-webkit-box;
    -webkit-line-clamp:2;
    -webkit-box-orient:vertical;

    overflow:hidden;
    text-overflow:ellipsis;

    min-height:48px;
}

.news-info{
    font-size:13px;
    color:#555;
    line-height:1.8;
}

.view-btn{
    width:100%;
    margin-top:12px;
    border-radius:12px;
    background:#003871;
    color:white;
    border:none;
    padding:10px;
    text-decoration:none;
    display:inline-block;
    text-align:center;
    font-weight:600;
}

.view-btn:hover{
    background:#002b59;
    color:white;
}

/* =========================
   PAGINATION
========================= */

.pagination{
    justify-content:center;
    margin-top:30px;
}

.page-link{
    border:none;
    margin:0 5px;
    border-radius:10px !important;
    color:#003871;
    font-weight:600;
}

.page-item.active .page-link{
    background:#003871;
    color:white;
}

/* =========================
   RESPONSIVE
========================= */

@media(max-width:768px){

    .portal-title{
        font-size:22px;
    }

    .news-image{
        height:200px;
    }

}

</style>
</head>

<body>

<!-- TOP STRIP -->
<div class="top-strip">
    <div class="container d-flex justify-content-between align-items-center flex-wrap">
        
        <div>
            QAA Certified by UGC Nepal
        </div>

        <div>
            <a href="https://www.ksl.edu.np" target="_blank">
                Visit Our Website
            </a>
        </div>

    </div>
</div>

<div class="container pb-5">

    <!-- HEADER -->
    <div class="main-header">

        <div class="d-flex align-items-center gap-3 flex-wrap">

            <div class="logo-box">
                <img src="logo/ksl_logo1.png">
            </div>

            <div>
                <div class="portal-title">
                    KSL Library Portal
                </div>

                <div class="portal-sub">
                    Newspaper Archive & Digital Library
                </div>
            </div>

        </div>

        <div class="info-text">
            View, Search, Download and Access Newspaper Cuttings & Archives
        </div>

    </div>

    <!-- FILTER -->
    <div class="filter-box">

        <form method="GET">

            <div class="row g-3">

                <div class="col-lg-3 col-md-6">
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control"
                        placeholder="Search title..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div class="col-lg-2 col-md-6">
                    <select name="theme" class="form-select">
                        <option value="">All Themes</option>

                        <option value="Law" <?= ($theme=='Law')?'selected':'' ?>>
                            Law
                        </option>

                        <option value="Crime" <?= ($theme=='Crime')?'selected':'' ?>>
                            Crime
                        </option>

                        <option value="Education" <?= ($theme=='Education')?'selected':'' ?>>
                            Education
                        </option>

                        <option value="Politics" <?= ($theme=='Politics')?'selected':'' ?>>
                            Politics
                        </option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <select name="newspaper" class="form-select">

                        <option value="">All Newspaper</option>

                        <option value="Kantipur" <?= ($newspaper=='Kantipur')?'selected':'' ?>>
                            Kantipur
                        </option>

                        <option value="Nagarik" <?= ($newspaper=='Nagarik')?'selected':'' ?>>
                            Nagarik
                        </option>

                        <option value="The Himalayan Times" <?= ($newspaper=='The Himalayan Times')?'selected':'' ?>>
                            The Himalayan Times
                        </option>

                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <input 
                        type="date" 
                        name="date" 
                        class="form-control"
                        value="<?= $date ?>"
                    >
                </div>

                <div class="col-lg-2 col-md-6">
                    <select name="sort" class="form-select">

                        <option value="newest" <?= ($sort=='newest')?'selected':'' ?>>
                            Newest
                        </option>

                        <option value="oldest" <?= ($sort=='oldest')?'selected':'' ?>>
                            Oldest
                        </option>

                        <option value="title" <?= ($sort=='title')?'selected':'' ?>>
                            Title A-Z
                        </option>

                    </select>
                </div>

                <div class="col-lg-1 col-md-6 d-grid">
                    <button class="search-btn">
                        GO
                    </button>
                </div>

            </div>

        </form>

    </div>

    <!-- CARDS -->
    <div class="row mt-4">

<?php while($row = mysqli_fetch_assoc($result)) {

$files = explode(",", $row['file_path']);

$cover = "";

$pdfIcon = "https://cdn-icons-png.flaticon.com/512/337/337946.png";

foreach ($files as $file) {

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    if (in_array($ext, ['jpg','jpeg','png','webp'])) {

        $cover = "admin/uploads/" . trim($file);
        break;
    }
}

if (!$cover) {
    $cover = $pdfIcon;
}
?>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">

            <div class="news-card">

                <div class="news-image">
                    <img src="<?= $cover ?>">
                </div>

                <div class="news-title">
                    <?= htmlspecialchars($row['title']) ?>
                </div>

                <div class="news-info">

                    <?php if(!empty($row['theme'])): ?>
                        <div>
                            <strong>Theme:</strong>
                            <?= htmlspecialchars($row['theme']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if(!empty($row['newspaper'])): ?>
                        <div>
                            <strong>Newspaper:</strong>
                            <?= htmlspecialchars($row['newspaper']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if(!empty($row['author'])): ?>
                        <div>
                            <strong>Author:</strong>
                            <?= htmlspecialchars($row['author']) ?>
                        </div>
                    <?php endif; ?>

                    <div>
                        <strong>Date:</strong>
                        <?= htmlspecialchars($row['upload_date']) ?>
                    </div>

                </div>

                <a href="view.php?id=<?= $row['id'] ?>" class="view-btn">
                    View Cutting
                </a>

            </div>

        </div>

<?php } ?>

    </div>

    <!-- PAGINATION -->
    <nav>

        <ul class="pagination">

<?php for($i=1; $i<=$totalPages; $i++): ?>

            <li class="page-item <?= ($i==$page)?'active':'' ?>">

                <a class="page-link" href="?page=<?= $i ?>">
                    <?= $i ?>
                </a>

            </li>

<?php endfor; ?>

        </ul>

    </nav>

</div>

</body>
</html>