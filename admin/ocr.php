<?php
/**
 * OCR endpoint used by the admin pages (JSON).
 *   GET  ocr.php?pending=1          → ids waiting for OCR       (viewer+)
 *   POST ocr.php  id=…&csrf=…       → read text for one document (editor+)
 *        add force=1 to also redo text corrected by staff
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('viewer');
header('Content-Type: application/json; charset=utf-8');

if (isset($_GET['pending'])) {
    echo json_encode([
        'available' => ocr_available(),
        'ids'       => array_map('intval', array_column(
            db_all("SELECT id FROM uploads WHERE ocr_status = 'pending' ORDER BY id"), 'id')),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST required']);
    exit;
}
csrf_verify();
if (!can('editor')) {
    http_response_code(403);
    echo json_encode(['error' => 'Editors only']);
    exit;
}
// Let other requests from this admin continue while OCR runs
session_write_close();

$id = (int)($_POST['id'] ?? 0);
try {
    $started = microtime(true);
    $status  = ocr_process_document($id, !empty($_POST['force']));
    $row     = db_one('SELECT title, CHAR_LENGTH(COALESCE(ocr_text, "")) AS chars FROM uploads WHERE id = ?', [$id]);
    audit('ocr_run', $id, 'OCR on “' . $row['title'] . '”: ' . (OCR_STATUSES[$status] ?? $status) . ', ' . $row['chars'] . ' characters',
          ['status' => $status, 'seconds' => round(microtime(true) - $started, 1)], $me);
    echo json_encode(['id' => $id, 'status' => $status, 'label' => OCR_STATUSES[$status] ?? $status, 'chars' => (int)$row['chars']]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['id' => $id, 'error' => $e->getMessage()]);
}
