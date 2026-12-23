<?php
require_once __DIR__ . '/includes/bootstrap.php';

/* =========================
   INPUT (validated)
========================= */
$search    = trim((string)($_GET['search'] ?? ''));
$theme     = trim((string)($_GET['theme'] ?? ''));
$newspaper = trim((string)($_GET['newspaper'] ?? ''));
$dateFrom  = valid_date($_GET['from'] ?? '') ? $_GET['from'] : '';
$dateTo    = valid_date($_GET['to'] ?? '') ? $_GET['to'] : '';
// legacy single-date links (?date=YYYY-MM-DD) still work
if (valid_date($_GET['date'] ?? '')) {
    $dateFrom = $dateTo = $_GET['date'];
}

$sorts = [
    'newest'  => ['Newest first', 'upload_date DESC, id DESC'],
    'oldest'  => ['Oldest first', 'upload_date ASC, id ASC'],
    'title'   => ['Title A–Z',    'title ASC'],
    'popular' => ['Most viewed',  'views DESC, upload_date DESC'],
];
$sort = isset($sorts[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'newest';

$limit = config('per_page');
$page  = max(1, (int)($_GET['page'] ?? 1));

/* =========================
   WHERE (prepared)
========================= */
$where  = ['1=1'];
$params = [];

if ($search !== '') {
    // Also searches the text read from the scans (OCR)
    $where[] = '(title LIKE ? OR description LIKE ? OR author LIKE ? OR theme LIKE ? OR newspaper LIKE ? OR ocr_text LIKE ?)';
    $like = '%' . addcslashes($search, '%_\\') . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if ($theme !== '') {
    $where[] = 'theme = ?';
    $params[] = $theme;
}
if ($newspaper !== '') {
    $where[] = 'newspaper = ?';
    $params[] = $newspaper;
}
if ($dateFrom !== '') {
    $where[] = 'upload_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'upload_date <= ?';
    $params[] = $dateTo;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

/* =========================
   TOTAL + PAGE DATA
========================= */
$total      = (int) db_value("SELECT COUNT(*) FROM uploads $whereSql", $params);
$totalPages = max(1, (int) ceil($total / $limit));
$page       = min($page, $totalPages);
$start      = ($page - 1) * $limit;

$rows = db_all(
    "SELECT id, title, theme, newspaper, author, upload_date, file_path, views, " . ($search !== '' ? 'ocr_text, description' : 'NULL AS ocr_text, NULL AS description') . "
     FROM uploads $whereSql ORDER BY {$sorts[$sort][1]} LIMIT ?, ?",
    array_merge($params, [$start, $limit])
);

/* =========================
   SIDEBAR DATA
========================= */
$themeOptions = option_list('theme', THEMES);
$paperOptions = option_list('newspaper', NEWSPAPERS);
$themeCounts  = db_all("SELECT theme, COUNT(*) AS c FROM uploads WHERE theme <> '' AND theme IS NOT NULL GROUP BY theme ORDER BY c DESC LIMIT 12");
$hasFilters   = $search !== '' || $theme !== '' || $newspaper !== '' || $dateFrom !== '' || $dateTo !== '';

$headerStats = [
    'documents'  => db_value('SELECT COUNT(*) FROM uploads'),
    'newspapers' => db_value("SELECT COUNT(DISTINCT newspaper) FROM uploads WHERE newspaper <> ''"),
];

$pageTitle = $hasFilters ? "Search results – KSL Library Portal" : 'KSL Library Portal';
include __DIR__ . '/includes/public_header.php';
?>

    <!-- FILTER -->
    <section class="panel filter-box no-print" aria-label="Search and filter">
        <form method="GET" role="search">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4 col-md-12">
                    <label class="form-label" for="search">Search</label>
                    <input type="search" id="search" name="search" class="form-control"
                           placeholder="Words in the title, author or the cutting itself…  (press / to focus)" value="<?= e($search) ?>">
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label" for="theme">Theme</label>
                    <select id="theme" name="theme" class="form-select" data-autosubmit>
                        <option value="">All themes</option>
                        <?php foreach ($themeOptions as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $theme === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label" for="newspaper">Newspaper</label>
                    <select id="newspaper" name="newspaper" class="form-select" data-autosubmit>
                        <option value="">All newspapers</option>
                        <?php foreach ($paperOptions as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $newspaper === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label" for="sort">Sort by</label>
                    <select id="sort" name="sort" class="form-select" data-autosubmit>
                        <?php foreach ($sorts as $key => [$label]): ?>
                            <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 d-grid">
                    <button class="btn btn-ksl" type="submit">Search</button>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label" for="from">Published from</label>
                    <input type="date" id="from" name="from" class="form-control" value="<?= e($dateFrom) ?>">
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label" for="to">Published to</label>
                    <input type="date" id="to" name="to" class="form-control" value="<?= e($dateTo) ?>">
                </div>
                <div class="col-lg-6 col-md-12 text-lg-end">
                    <?php if ($hasFilters): ?>
                        <a href="index.php" class="btn btn-ksl-outline">✕ Clear all filters</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if ($themeCounts): ?>
        <div class="mt-3">
            <span class="form-label d-block mb-2">Browse by theme</span>
            <?php foreach ($themeCounts as $tc): ?>
                <a class="chip <?= $theme === $tc['theme'] ? 'active' : '' ?>"
                   href="<?= e(query_with(['theme' => $theme === $tc['theme'] ? '' : $tc['theme'], 'page' => ''])) ?>">
                    <?= e($tc['theme']) ?> <span class="count"><?= (int)$tc['c'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- RESULT SUMMARY -->
    <div class="d-flex justify-content-between align-items-center mt-4 mb-2 flex-wrap gap-2">
        <div class="text-muted small" aria-live="polite">
            <?php if ($total): ?>
                Showing <strong><?= $start + 1 ?>–<?= $start + count($rows) ?></strong> of <strong><?= number_format($total) ?></strong> documents
            <?php endif; ?>
            <?php if ($search !== ''): ?> for “<strong><?= e($search) ?></strong>”<?php endif; ?>
        </div>
    </div>

    <!-- CARDS -->
    <div class="row">
    <?php if (!$rows): ?>
        <div class="col-12">
            <div class="panel empty-state">
                <div class="icon">🔎</div>
                <h2 class="h5 mt-2">No documents found</h2>
                <p>Try a different keyword, remove a filter, or widen the date range.</p>
                <?php if ($hasFilters): ?><a href="index.php" class="btn btn-ksl">Show all documents</a><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($rows as $row):
        $files = document_files($row['file_path']);
        $thumb = document_thumb($row);
        // Where did the search term match? Show a snippet if only inside the scan text
        $inMeta  = $search !== '' && mb_stripos(implode(' ', [$row['title'], $row['theme'], $row['newspaper'], $row['author']]), $search) !== false;
        $snippet = ($search !== '' && !$inMeta) ? (text_snippet($row['description'], $search) ?? text_snippet($row['ocr_text'], $search)) : null;
        $snippetFromScan = $snippet !== null && text_snippet($row['description'], $search) === null;
        $link = 'view.php?id=' . (int)$row['id'] . ($search !== '' ? '&q=' . rawurlencode($search) : '');
    ?>
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <article class="news-card">
                <a class="news-image" href="<?= e($link) ?>" tabindex="-1" aria-hidden="true">
                    <?php if ($thumb): ?>
                        <img src="<?= e($thumb) ?>" alt="" loading="lazy" decoding="async">
                    <?php else: ?>
                        <div class="pdf-ph"><img src="assets/img/pdf.svg" alt="" style="width:72px;height:72px;object-fit:contain"><div>PDF document</div></div>
                    <?php endif; ?>
                    <?php if (count($files) > 1): ?>
                        <span class="file-badge"><?= count($files) ?> files</span>
                    <?php elseif ($thumb && !document_cover($row)): ?>
                        <span class="file-badge">PDF</span>
                    <?php endif; ?>
                </a>

                <h2 class="news-title"><?= hl($row['title'], $search) ?></h2>

                <div class="news-info">
                    <?php if (!empty($row['theme'])): ?>
                        <div><strong>Theme:</strong> <?= hl($row['theme'], $search) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($row['newspaper'])): ?>
                        <div><strong>Newspaper:</strong> <?= hl($row['newspaper'], $search) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($row['author'])): ?>
                        <div><strong>Author:</strong> <?= hl($row['author'], $search) ?></div>
                    <?php endif; ?>
                    <div><strong>Date:</strong> <time datetime="<?= e($row['upload_date']) ?>"><?= e(format_date($row['upload_date'])) ?></time></div>
                </div>

                <?php if ($snippet): ?>
                    <div class="match-snippet">
                        <span class="match-label"><?= $snippetFromScan ? '🔍 Found in the scanned text' : '🔍 Found in the summary' ?></span>
                        <?= hl($snippet, $search) ?>
                    </div>
                <?php endif; ?>

                <a href="<?= e($link) ?>" class="view-btn">View Cutting</a>
            </article>
        </div>
    <?php endforeach; ?>
    </div>

    <!-- PAGINATION (keeps all filters) -->
    <?php if ($totalPages > 1): ?>
    <nav aria-label="Pages" class="no-print">
        <ul class="pagination">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(query_with(['page' => $page - 1])) ?>">‹ Prev</a>
            </li>
            <?php foreach (page_window($page, $totalPages) as $p): ?>
                <?php if ($p === '…'): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php else: ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e(query_with(['page' => $p])) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(query_with(['page' => $page + 1])) ?>">Next ›</a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
