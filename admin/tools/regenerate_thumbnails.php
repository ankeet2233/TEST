<?php
/**
 * Build thumbnails for every uploaded file (run once after upgrading,
 * or after changing thumb_width in the config).
 *
 *   php admin/tools/regenerate_thumbnails.php          # only missing ones
 *   php admin/tools/regenerate_thumbnails.php --force  # rebuild all
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../../includes/bootstrap.php';

$force = in_array('--force', $argv, true);
$made = $skipped = $failed = 0;
foreach (db_all('SELECT id, file_path FROM uploads ORDER BY id') as $row) {
    foreach (document_files($row['file_path']) as $file) {
        if (!$force && is_file(thumb_dir() . thumb_name($file))) {
            $skipped++;
            continue;
        }
        if (make_thumbnail($file)) {
            $made++;
            echo "  ✓ $file\n";
        } else {
            $failed++;
            echo "  ✗ $file" . (file_ext($file) === 'pdf' && !tool_available('pdftoppm_bin') ? ' (install poppler-utils for PDF thumbnails)' : '') . "\n";
        }
    }
}
echo "Created $made, already present $skipped, failed $failed.\n";
