<?php
session_start();
require_once("conn.php");

/* =========================
   LOGIN CHECK
========================= */
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin.php");
    exit;
}

$username = $_SESSION["username"];

$iframeContent = $_GET['content'] ?? 'dashboard';

/* =========================
   DASHBOARD COUNTS
========================= */

/* TOTAL DOCUMENTS */
$totalDocs = 0;

$q1 = $conn->query("SELECT COUNT(*) as total FROM uploads");

if($q1){
    $totalDocs = $q1->fetch_assoc()['total'];
}

/* TOTAL THEMES */
$totalThemes = 0;

$q2 = $conn->query("SELECT COUNT(DISTINCT theme) as total FROM uploads WHERE theme IS NOT NULL AND theme != ''");

if($q2){
    $totalThemes = $q2->fetch_assoc()['total'];
}

/* TOTAL NEWSPAPERS */
$totalPapers = 0;

$q3 = $conn->query("SELECT COUNT(DISTINCT newspaper) as total FROM uploads WHERE newspaper IS NOT NULL AND newspaper != ''");

if($q3){
    $totalPapers = $q3->fetch_assoc()['total'];
}

/* TOTAL AUTHORS */
$totalAuthors = 0;

$q4 = $conn->query("SELECT COUNT(DISTINCT author) as total FROM uploads WHERE author IS NOT NULL AND author != ''");

if($q4){
    $totalAuthors = $q4->fetch_assoc()['total'];
}

/* =========================
   TOP THEMES
========================= */

$topThemes = $conn->query("
SELECT theme, COUNT(*) as total
FROM uploads
WHERE theme IS NOT NULL AND theme != ''
GROUP BY theme
ORDER BY total DESC
LIMIT 5
");

/* =========================
   TOP NEWSPAPERS
========================= */

$topPapers = $conn->query("
SELECT newspaper, COUNT(*) as total
FROM uploads
WHERE newspaper IS NOT NULL AND newspaper != ''
GROUP BY newspaper
ORDER BY total DESC
LIMIT 5
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard</title>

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
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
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

</style>

</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">

    <div class="logo">

        <img src="logo/ksl_logo1.png">

        <h2>KSL Admin Panel</h2>

    </div>

    <div class="user-box">
        👤 <?= htmlspecialchars($username); ?>
    </div>

    <a href="?content=dashboard">
        <i class="fa fa-home"></i>
        Dashboard
    </a>

    <a href="?content=upload">
        <i class="fa fa-upload"></i>
        Upload Documents
    </a>

    <a href="?content=documents">
        <i class="fa fa-folder-open"></i>
        Documents
    </a>

</div>

<!-- MAIN -->
<div class="main-content">

    <!-- TOPBAR -->
    <div class="topbar">

        <div class="top-title">
            Admin Dashboard
        </div>

        <a href="logout.php" class="logout">
            <i class="fa fa-sign-out-alt"></i>
            Logout
        </a>

    </div>

    <!-- CONTENT -->
    <div class="content">

<?php if ($iframeContent === 'dashboard'): ?>

        <!-- STATS -->
        <div class="dashboard-grid">

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa fa-folder"></i>
                </div>

                <div class="stat-number">
                    <?= $totalDocs ?>
                </div>

                <div class="stat-label">
                    Total Documents
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa fa-layer-group"></i>
                </div>

                <div class="stat-number">
                    <?= $totalThemes ?>
                </div>

                <div class="stat-label">
                    Total Themes
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa fa-newspaper"></i>
                </div>

                <div class="stat-number">
                    <?= $totalPapers ?>
                </div>

                <div class="stat-label">
                    Newspapers
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa fa-user"></i>
                </div>

                <div class="stat-number">
                    <?= $totalAuthors ?>
                </div>

                <div class="stat-label">
                    Authors
                </div>

            </div>

        </div>

        <!-- TABLES -->
        <div class="table-grid">

            <!-- THEMES -->
            <div class="table-card">

                <div class="table-title">
                    📚 Top Themes
                </div>

                <div class="table-list">

<?php while($theme = $topThemes->fetch_assoc()): ?>

                    <div class="table-row">

                        <div>
                            <?= htmlspecialchars($theme['theme']) ?>
                        </div>

                        <div class="badge">
                            <?= $theme['total'] ?>
                        </div>

                    </div>

<?php endwhile; ?>

                </div>

            </div>

            <!-- NEWSPAPERS -->
            <div class="table-card">

                <div class="table-title">
                    📰 Top Newspapers
                </div>

                <div class="table-list">

<?php while($paper = $topPapers->fetch_assoc()): ?>

                    <div class="table-row">

                        <div>
                            <?= htmlspecialchars($paper['newspaper']) ?>
                        </div>

                        <div class="badge">
                            <?= $paper['total'] ?>
                        </div>

                    </div>

<?php endwhile; ?>

                </div>

            </div>

        </div>

<?php else: ?>

        <iframe src="<?= $iframeContent ?>.php"></iframe>

<?php endif; ?>

    </div>

</div>

</body>

</html>