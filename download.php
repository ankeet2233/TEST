<?php
/* Public download: a single file is sent as-is, several files as a ZIP. */
require_once __DIR__ . '/includes/bootstrap.php';

$id  = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$row = $id ? db_one('SELECT id, title, file_path FROM uploads WHERE id = ?', [$id]) : null;

if (!$row) {
    http_response_code(404);
    exit('Document not found.');
}
send_document_download($row);
