<?php
/**
 * Process the OCR queue from the command line or a scheduled task (cron).
 *
 *   php admin/tools/ocr_worker.php              # all documents waiting for OCR
 *   php admin/tools/ocr_worker.php --all        # re-read every document (keeps staff corrections)
 *   php admin/tools/ocr_worker.php --id=12      # one document
 *
 * Example cron entry (every 10 minutes):
 *   0,10,20,30,40,50 * * * * php /var/www/ksl/admin/tools/ocr_worker.php > /dev/null 2>&1
 * On Windows use Task Scheduler with: php.exe C:\xampp\htdocs\ksl\admin\tools\ocr_worker.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../../includes/auth.php';

$opts = getopt('', ['all', 'id:']);
if (!ocr_available()) {
    fwrite(STDERR, "Tesseract is not available. Install it (see README) or set 'tesseract_bin' in includes/config.local.php.\n");
    exit(1);
}

if (isset($opts['id'])) {
    $ids = [(int)$opts['id']];
} elseif (isset($opts['all'])) {
    $ids = array_column(db_all("SELECT id FROM uploads WHERE ocr_status <> 'manual' ORDER BY id"), 'id');
} else {
    $ids = array_column(db_all("SELECT id FROM uploads WHERE ocr_status = 'pending' ORDER BY id"), 'id');
}

// Only one worker at a time
// (shared by every user that runs it, e.g. root by hand and www-data from cron)
$lockPath = sys_get_temp_dir() . '/ksl_ocr_worker_' . substr(md5(__DIR__), 0, 8) . '.lock';
$lock = @fopen($lockPath, 'c');
if ($lock) {
    @chmod($lockPath, 0666);
} else {
    // Lock file owned by another user and not writable: fall back to a per-user lock
    $lock = fopen(sys_get_temp_dir() . '/ksl_ocr_worker_' . substr(md5(__DIR__), 0, 8) . '_' . getmyuid() . '.lock', 'c');
}
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Another OCR worker is already running.\n";
    exit(0);
}

echo 'OCR languages: ' . ocr_languages() . ', documents: ' . count($ids) . "\n";
foreach ($ids as $id) {
    $t = microtime(true);
    $status = ocr_process_document((int)$id);
    printf("  #%d  %-8s %5.1fs\n", $id, $status, microtime(true) - $t);
    audit('ocr_run', (int)$id, 'OCR from the command line: ' . (OCR_STATUSES[$status] ?? $status));
}
echo "Done.\n";
