<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id  = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$row = $id ? db_one('SELECT * FROM uploads WHERE id = ?', [$id]) : null;

if (!$row) {
    http_response_code(404);
    $pageTitle = 'Document not found – KSL Library Portal';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="panel empty-state mt-4"><div class="icon">📄</div><h1 class="h4">Document not found</h1>',
         '<p>It may have been removed or the link is incorrect.</p><a class="btn btn-ksl" href="index.php">Back to Library</a></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit;
}

/* Count one view per document per browser session */
start_secure_session();
if (empty($_SESSION['viewed'][$id])) {
    db_query('UPDATE uploads SET views = views + 1 WHERE id = ?', [$id]);
    $_SESSION['viewed'][$id] = true;
    $row['views']++;
}

$q      = trim((string)($_GET['q'] ?? ''));   // search term the visitor came from
$files  = document_files($row['file_path']);
$images = array_values(array_filter($files, 'is_image_file'));
$pdfs   = array_values(array_filter($files, fn($f) => file_ext($f) === 'pdf'));

/* Related: same theme first, then same newspaper */
$related = db_all(
    'SELECT id, title, upload_date, file_path FROM uploads
     WHERE id <> ? AND ((theme <> "" AND theme = ?) OR (newspaper <> "" AND newspaper = ?))
     ORDER BY (theme = ?) DESC, upload_date DESC LIMIT 6',
    [$id, (string)$row['theme'], (string)$row['newspaper'], (string)$row['theme']]
);

/* Previous / next document by date (for browsing) */
$prev = db_one('SELECT id, title FROM uploads WHERE (upload_date, id) < (?, ?) ORDER BY upload_date DESC, id DESC LIMIT 1', [$row['upload_date'], $id]);
$next = db_one('SELECT id, title FROM uploads WHERE (upload_date, id) > (?, ?) ORDER BY upload_date ASC, id ASC LIMIT 1', [$row['upload_date'], $id]);

/* Citation (newspaper-article style) */
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$permalink = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . strtok($_SERVER['REQUEST_URI'] ?? '/view.php', '?') . '?id=' . $id;
$citation = trim(
    ($row['author'] ? $row['author'] . ', ' : '') .
    '"' . $row['title'] . '", ' .
    ($row['newspaper'] ? $row['newspaper'] . ', ' : '') .
    format_date($row['upload_date']) .
    '. KSL Library Newspaper Archive, ' . $permalink . ' (accessed ' . date('j M Y') . ').'
);

$pageTitle       = $row['title'] . ' – KSL Library Portal';
$pageDescription = $row['description'] ?: ($row['title'] . ($row['newspaper'] ? ' — ' . $row['newspaper'] : '') . ', ' . format_date($row['upload_date']));
$extraHead = [
    '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/viewerjs@1.11.6/dist/viewer.min.css">',
    '<meta property="og:title" content="' . e($row['title']) . '">',
    '<meta property="og:description" content="' . e($pageDescription) . '">',
    ($og = document_thumb($row)) ? '<meta property="og:image" content="' . e(dirname($permalink) . '/' . strtok($og, '?')) . '">' : '',
];
$extraScripts = [
    $pdfs ? '<script type="module" src="assets/js/pdf-viewer.js?v=1"></script>' : '',
    '<script src="https://cdn.jsdelivr.net/npm/viewerjs@1.11.6/dist/viewer.min.js"></script>',
    <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    var gallery = document.getElementById('gallery');
    if (!gallery || typeof Viewer === 'undefined') return;
    var viewer = new Viewer(gallery, {
        url: 'data-original', toolbar: { zoomIn: 1, zoomOut: 1, oneToOne: 1, reset: 1, prev: 1, play: 0, next: 1, rotateLeft: 1, rotateRight: 1, flipHorizontal: 0, flipVertical: 0 },
        title: [1, function (image, imageData) { return image.alt; }]
    });
    document.querySelectorAll('[data-open-image]').forEach(function (t) {
        t.addEventListener('click', function () { viewer.view(+t.getAttribute('data-open-image')); });
    });
});
</script>
JS
];

include __DIR__ . '/includes/public_header.php';
?>

    <nav class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2 no-print" aria-label="Document navigation">
        <a href="index.php" onclick="if (document.referrer.indexOf(location.host) !== -1) { history.back(); return false; }" class="btn btn-ksl d-inline-flex align-items-center">← Back to Library</a>
        <div class="d-flex gap-2">
            <?php if ($prev): ?><a class="btn btn-ksl-outline" href="view.php?id=<?= (int)$prev['id'] ?>" title="<?= e($prev['title']) ?>">‹ Older</a><?php endif; ?>
            <?php if ($next): ?><a class="btn btn-ksl-outline" href="view.php?id=<?= (int)$next['id'] ?>" title="<?= e($next['title']) ?>">Newer ›</a><?php endif; ?>
        </div>
    </nav>

    <div class="row g-4 mt-1">
        <!-- MAIN -->
        <div class="col-lg-8">
            <section class="panel">
                <h1 class="doc-title"><?= e($row['title']) ?></h1>
                <?php if (!empty($row['description'])): ?>
                    <p class="mt-2 mb-3" style="white-space:pre-line"><?= e($row['description']) ?></p>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2 no-print mb-3">
                    <a class="btn btn-ksl" href="download.php?id=<?= $id ?>">⬇ Download<?= count($files) > 1 ? ' all (ZIP)' : '' ?></a>
                    <button type="button" class="btn btn-ksl-outline" id="shareBtn">🔗 Share</button>
                    <button type="button" class="btn btn-ksl-outline" onclick="window.print()">🖨 Print</button>
                </div>

                <?php if ($images): ?>
                    <?php if (count($images) > 1): ?>
                        <div class="thumb-strip mb-3 no-print">
                            <?php foreach ($images as $i => $img): ?>
                                <img src="<?= e(thumb_url($img)) ?>" alt="Page <?= $i + 1 ?>" data-open-image="<?= $i ?>" loading="lazy">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <p class="small text-muted no-print">Click an image to open the viewer: zoom with the mouse wheel / pinch, drag to pan, rotate from the toolbar.</p>
                    <div id="gallery" class="gallery">
                        <?php foreach ($images as $i => $img): ?>
                            <img src="<?= e(config('upload_url') . $img) ?>" data-original="<?= e(config('upload_url') . $img) ?>"
                                 alt="<?= e($row['title']) ?> – page <?= $i + 1 ?>" loading="<?= $i ? 'lazy' : 'eager' ?>">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php foreach ($pdfs as $pdf): ?>
                    <div class="pdfjs" data-pdf="<?= e(config('upload_url') . $pdf) ?>">
                        <!-- Shown until PDF.js loads, or if it can't -->
                        <object class="pdf-frame" data="<?= e(config('upload_url') . $pdf) ?>#view=FitH" type="application/pdf">
                            <div class="alert alert-info m-3">
                                Your browser cannot display PDFs inline.
                                <a href="<?= e(config('upload_url') . $pdf) ?>" target="_blank" rel="noopener">Open the PDF</a>.
                            </div>
                        </object>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($row['ocr_text'])):
                    $qInText = $q !== '' && mb_stripos($row['ocr_text'], $q) !== false; ?>
                    <details class="ocr-panel mt-3" <?= $qInText ? 'open' : '' ?>>
                        <summary>📝 Text of this cutting<?= $qInText ? ' — “' . e($q) . '” found' : '' ?></summary>
                        <p class="small text-muted mt-2 mb-0">
                            Read automatically from the scan<?= $row['ocr_status'] === 'manual' ? ' and checked by library staff' : ', so it may contain mistakes. Always check against the image' ?>.
                        </p>
                        <div class="ocr-text" id="ocrText"><?= hl($row['ocr_text'], $q) ?></div>
                        <button type="button" class="btn btn-sm btn-ksl-outline mt-2 no-print" data-copy="#ocrText">📋 Copy text</button>
                    </details>
                <?php endif; ?>

                <?php if (!$files): ?>
                    <div class="alert alert-warning">No files are attached to this document.</div>
                <?php endif; ?>
            </section>
        </div>

        <!-- SIDEBAR -->
        <aside class="col-lg-4">
            <section class="panel mb-4">
                <h2 class="h6 text-uppercase text-muted">Details</h2>
                <table class="table table-sm meta-table mb-0">
                    <?php if ($row['theme']): ?>
                        <tr><th>Theme</th><td><a href="index.php?theme=<?= urlencode($row['theme']) ?>"><?= e($row['theme']) ?></a></td></tr>
                    <?php endif; ?>
                    <?php if ($row['newspaper']): ?>
                        <tr><th>Newspaper</th><td><a href="index.php?newspaper=<?= urlencode($row['newspaper']) ?>"><?= e($row['newspaper']) ?></a></td></tr>
                    <?php endif; ?>
                    <?php if ($row['author']): ?>
                        <tr><th>Author</th><td><a href="index.php?search=<?= urlencode($row['author']) ?>"><?= e($row['author']) ?></a></td></tr>
                    <?php endif; ?>
                    <tr><th>Published</th><td><time datetime="<?= e($row['upload_date']) ?>"><?= e(format_date($row['upload_date'])) ?></time></td></tr>
                    <tr><th>Files</th><td><?= count($images) ?> image(s), <?= count($pdfs) ?> PDF(s)</td></tr>
                    <tr><th>Views</th><td><?= number_format((int)$row['views']) ?></td></tr>
                </table>
            </section>

            <section class="panel mb-4">
                <h2 class="h6 text-uppercase text-muted">Cite this cutting</h2>
                <div class="cite-box" id="citation"><?= e($citation) ?></div>
                <button type="button" class="btn btn-sm btn-ksl-outline mt-2 no-print" data-copy="#citation">📋 Copy citation</button>
            </section>

            <?php if ($related): ?>
            <section class="panel related no-print">
                <h2 class="h6 text-uppercase text-muted">Related cuttings</h2>
                <?php foreach ($related as $r): $c = document_thumb($r); ?>
                    <a href="view.php?id=<?= (int)$r['id'] ?>" class="item">
                        <?php if ($c): ?>
                            <img src="<?= e($c) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="ph">PDF</span>
                        <?php endif; ?>
                        <span>
                            <span class="d-block fw-semibold small"><?= e($r['title']) ?></span>
                            <span class="small text-muted"><?= e(format_date($r['upload_date'])) ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </section>
            <?php endif; ?>
        </aside>
    </div>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
