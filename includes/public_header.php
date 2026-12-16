<?php
/** @var string $pageTitle */
$pageTitle = $pageTitle ?? 'KSL Library Portal';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= e($pageDescription ?? 'KSL Library Portal – newspaper cuttings archive and digital library of Kathmandu School of Law.') ?>">
<title><?= e($pageTitle) ?></title>
<link rel="icon" href="logo/ksl_logo1.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<?php foreach ($extraHead ?? [] as $tag) echo $tag, "\n"; ?>
<link href="assets/css/portal.css?v=3" rel="stylesheet">
<link href="assets/css/pdf-viewer.css?v=1" rel="stylesheet">
<script src="assets/js/portal.js?v=3"></script>
</head>
<body>
<a href="#main" class="skip-link">Skip to content</a>

<div class="top-strip no-print">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>QAA Certified by UGC Nepal</div>
        <div class="d-flex align-items-center gap-3">
            <button type="button" id="themeToggle" class="theme-toggle" aria-label="Toggle dark mode">🌙 Dark</button>
            <a href="https://www.ksl.edu.np" target="_blank" rel="noopener">Visit Our Website</a>
        </div>
    </div>
</div>

<div class="container pb-4">
    <header class="panel main-header">
        <div class="d-flex align-items-center gap-3 flex-wrap justify-content-between">
            <a href="index.php" class="d-flex align-items-center gap-3 text-decoration-none">
                <div class="logo-box"><img src="logo/ksl_logo1.png" alt="Kathmandu School of Law logo"></div>
                <div>
                    <div class="portal-title">KSL Library Portal</div>
                    <div class="portal-sub">Newspaper Archive &amp; Digital Library</div>
                </div>
            </a>
            <?php if (!empty($headerStats)): ?>
            <div class="d-flex gap-2 flex-wrap">
                <?php foreach ($headerStats as $label => $value): ?>
                    <span class="stat-pill"><?= e(number_format((int)$value)) ?> <?= e($label) ?></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </header>
<main id="main">
