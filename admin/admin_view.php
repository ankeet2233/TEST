<?php
require_once("../conn.php");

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
<title><?= htmlspecialchars($row['title']) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<link rel="stylesheet" href="https://unpkg.com/xzoom/dist/xzoom.css">
<script src="https://unpkg.com/xzoom/dist/xzoom.min.js"></script>

<style>
body { background:#f5f7fa; }

.navbar { background:#003871; }
.navbar-brand {
    color:#fff;
    display:flex;
    align-items:center;
}
.navbar-brand img {
    height:40px;
    margin-right:10px;
}

.viewer {
    width:70%;
    margin:30px auto;
    background:#fff;
    padding:20px;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,0.1);
}

.xzoom {
    width:100%;
    margin-bottom:15px;
}

iframe {
    width:100%;
    height:500px;
    border:none;
    margin-bottom:15px;
}

@media(max-width:768px){
    .viewer { width:95%; }
}
</style>
</head>

<body>

<nav class="navbar">
<div class="container">
    <a class="navbar-brand">
        <img src="../logo/ksl_logo1.png">
        News Library
    </a>
</div>
</nav>

<div class="container mt-4">

<div class="card p-3 mb-3">
    <h3><?= htmlspecialchars($row['title']) ?></h3>
    <p><b>Theme:</b> <?= $row['theme'] ?></p>
    <p><b>Newspaper:</b> <?= $row['newspaper'] ?></p>
    <p><b>Date:</b> <?= $row['upload_date'] ?></p>
</div>

<div class="viewer">

<?php
$files = explode(",", $row['file_path']);

foreach ($files as $file):

    $file = trim($file);
    if ($file == "") continue;

    // ✅ FIXED PATH
    $path = "uploads/" . $file;

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    // DEBUG (remove later if needed)
    if (!file_exists($path)) {
        echo "<p style='color:red;'>File not found: $path</p>";
        continue;
    }
?>

<?php if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) { ?>

    <img class="xzoom"
         src="<?= $path ?>"
         xoriginal="<?= $path ?>">

<?php } elseif ($ext == 'pdf') { ?>

    <iframe src="<?= $path ?>#toolbar=0"></iframe>

<?php } else { ?>

    <p>Unsupported file: <?= htmlspecialchars($file) ?></p>

<?php } ?>

<?php endforeach; ?>

</div>

</div>

<script>
$(document).ready(function () {
    $(".xzoom").xzoom({
        zoomWidth: 400,
        title: false,
        tint: "#333",
        Xoffset: 15
    });
});
</script>

</body>
</html>