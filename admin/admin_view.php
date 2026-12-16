<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$id  = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$row = $id ? db_one('SELECT * FROM uploads WHERE id = ?', [$id]) : null;
if (!$row) {
    http_response_code(404);
    exit('Record not found');
}
$files = document_files($row['file_path']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title><?= e($row['title']) ?> – Admin View</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/viewerjs@1.11.6/dist/viewer.min.css">
<style>
body { background:#f5f7fa; }
.navbar { background:#003871; }
.navbar-brand { color:#fff !important; display:flex; align-items:center; }
.navbar-brand img { height:40px; margin-right:10px; }
.viewer-box { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); }
.gallery img { width:100%; margin-bottom:15px; cursor:zoom-in; border-radius:8px; }
.pdf-frame { width:100%; height:85vh; border:none; margin-bottom:15px; }
</style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <span class="navbar-brand"><img src="logo/ksl_logo1.png" alt="">News Library – Admin</span>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-warning" href="edit.php?id=<?= (int)$row['id'] ?>">Edit</a>
            <a class="btn btn-sm btn-light" href="download.php?id=<?= (int)$row['id'] ?>">Download</a>
            <a class="btn btn-sm btn-outline-light" href="../view.php?id=<?= (int)$row['id'] ?>" target="_blank" rel="noopener">Public page</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <div class="card p-3 mb-3">
        <h3><?= e($row['title']) ?></h3>
        <?php if ($row['description']): ?><p style="white-space:pre-line"><?= e($row['description']) ?></p><?php endif; ?>
        <p class="mb-1"><b>Theme:</b> <?= e($row['theme'] ?: '—') ?></p>
        <p class="mb-1"><b>Newspaper:</b> <?= e($row['newspaper'] ?: '—') ?></p>
        <p class="mb-1"><b>Author:</b> <?= e($row['author'] ?: '—') ?></p>
        <p class="mb-1"><b>Date:</b> <?= e($row['upload_date']) ?></p>
        <p class="mb-0"><b>Views:</b> <?= number_format((int)$row['views']) ?></p>
    </div>

    <div class="viewer-box">
        <div id="gallery" class="gallery">
        <?php foreach ($files as $file):
            if (!is_file(upload_path($file))): ?>
                <div class="alert alert-danger">File missing on server: <?= e($file) ?></div>
            <?php elseif (is_image_file($file)): ?>
                <img src="uploads/<?= e($file) ?>" alt="<?= e($file) ?>" loading="lazy">
            <?php elseif (file_ext($file) === 'pdf'): ?>
                <object class="pdf-frame" data="uploads/<?= e($file) ?>" type="application/pdf">
                    <a href="uploads/<?= e($file) ?>" target="_blank" rel="noopener">Open PDF</a>
                </object>
            <?php else: ?>
                <p>Unsupported file: <?= e($file) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/viewerjs@1.11.6/dist/viewer.min.js"></script>
<script>
if (window.Viewer && document.querySelector('#gallery img')) {
    new Viewer(document.getElementById('gallery'), { filter: function (img) { return img.tagName === 'IMG'; } });
}
</script>
</body>
</html>
