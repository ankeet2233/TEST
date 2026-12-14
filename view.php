<?php
require_once("conn.php");

$id = $_GET['id'] ?? 0;

$sql = "SELECT * FROM uploads WHERE id = $id";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    die("Record not found");
}

$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($row['title']) ?></title>

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- xZoom -->
<link rel="stylesheet" href="https://unpkg.com/xzoom/dist/xzoom.css">
<script src="https://unpkg.com/xzoom/dist/xzoom.min.js"></script>

<style>

body{
    background:#f3f5f9;
    font-family:'Segoe UI', sans-serif;
}

/* =========================
   TOP STRIP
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
   BACK BUTTON
========================= */

.back-btn{
    background:#003871;
    color:white;
    border:none;
    padding:10px 18px;
    border-radius:12px;
    text-decoration:none;
    font-weight:600;
    display:inline-block;
}

.back-btn:hover{
    background:#002b59;
    color:white;
}

/* =========================
   INFO CARD
========================= */

.info-card{
    background:white;
    border-radius:18px;
    padding:25px;
    margin-top:20px;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
}

.info-title{
    font-size:28px;
    font-weight:700;
    color:#003871;
    margin-bottom:20px;
}

.info-text{
    font-size:15px;
    color:#444;
    line-height:2;
}

/* =========================
   VIEWER
========================= */

.viewer{
    background:white;
    border-radius:20px;
    padding:20px;
    margin-top:25px;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
}

/* IMAGE */

.xzoom{
    width:100%;
    border-radius:18px;
    margin-bottom:20px;
    border:1px solid #e5e8ef;
}

/* PDF */

iframe{
    width:100%;
    height:90vh;
    border:none;
    border-radius:18px;
    margin-bottom:20px;
}

/* MOBILE */

@media(max-width:768px){

    .portal-title{
        font-size:22px;
    }

    iframe{
        height:70vh;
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

    </div>

    <!-- BACK BUTTON -->
    <div class="mt-4">
        <a href="index.php" class="back-btn">
            ← Back to Library
        </a>
    </div>

    <!-- INFO -->
    <div class="info-card">

        <div class="info-title">
            <?= htmlspecialchars($row['title']) ?>
        </div>

        <div class="info-text">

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

    </div>

    <!-- VIEWER -->
    <div class="viewer">

<?php
$files = explode(",", $row['file_path']);

foreach ($files as $file):

    $file = trim($file);

    if ($file == "") continue;

    $path = "admin/uploads/" . $file;

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
?>

    <?php if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) { ?>

        <!-- IMAGE -->
        <img 
            class="xzoom"
            src="<?= $path ?>"
            xoriginal="<?= $path ?>"
        >

    <?php } elseif ($ext == 'pdf') { ?>

        <!-- PDF -->
        <iframe src="<?= $path ?>#toolbar=0"></iframe>

    <?php } else { ?>

        <div class="alert alert-danger">
            Unsupported file:
            <?= htmlspecialchars($file) ?>
        </div>

    <?php } ?>

<?php endforeach; ?>

    </div>

</div>

<!-- XZOOM -->
<script>

$(document).ready(function(){

    $(".xzoom").each(function(){

        $(this).xzoom({

            zoomWidth: 400,
            title: false,
            tint: "#333",
            Xoffset: 15

        });

    });

});

</script>

</body>
</html>