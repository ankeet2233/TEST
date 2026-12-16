<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('editor');
require_once __DIR__ . '/partials/document_save.php';

$success = '';
$errors  = [];
$notices = [];
$doc     = [];

if (post_too_large()) {
    $errors[] = 'The upload is larger than the server allows (' . ini_get('post_max_size') . '). Upload fewer or smaller files.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    [$doc, $errors] = read_document_form();

    if (!$errors) {
        [$saved, $notices] = handle_uploads('files');

        if (!$saved) {
            $errors[] = 'Please select at least one valid file (JPG, PNG, WEBP or PDF).';
        } else {
            db_query(
                'INSERT INTO uploads (title, description, theme, newspaper, upload_date, file_path, author, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$doc['title'], $doc['description'], $doc['theme'], $doc['newspaper'],
                 $doc['upload_date'], implode(',', $saved), $doc['author'], (int)$me['id']]
            );
            global $conn;
            $newId = $conn->insert_id;
            audit('document_upload', $newId, 'Uploaded “' . $doc['title'] . '” with ' . count($saved) . ' file(s)', [
                'title' => $doc['title'], 'theme' => $doc['theme'], 'newspaper' => $doc['newspaper'],
                'author' => $doc['author'], 'date' => $doc['upload_date'], 'files' => $saved,
                'rejected' => $notices,
            ]);
            after_document_saved($newId, $saved);
            $success = 'Document uploaded successfully with ' . count($saved) . ' file(s).';
            $doc = [];   // clear the form for the next upload
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Upload Documents</title>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="css/nepali.datepicker.v5.0.6.min.css" rel="stylesheet">
<link href="css/admin-forms.css?v=2" rel="stylesheet">
</head>
<body>

<div class="page-header">
    <div class="page-title">📤 Upload Documents</div>
    <div class="page-sub">Upload newspaper cuttings, PDFs and digital archives</div>
</div>

<div class="upload-card">
    <?php include __DIR__ . '/partials/alerts.php'; ?>
    <?php if ($success && !empty($newId)): ?>
        <p style="margin:-6px 0 18px;font-size:14px;">
            <a href="../view.php?id=<?= (int)$newId ?>" target="_blank" rel="noopener">View it on the public site →</a>
            &nbsp;·&nbsp; <a href="edit.php?id=<?= (int)$newId ?>">Edit</a>
        </p>
        <?php if (ocr_available()): ?>
        <div class="alert alert-info" id="ocrStatus" data-id="<?= (int)$newId ?>">⏳ Reading the text from the scans so it can be searched… You can keep working; anything unfinished is picked up from the dashboard.</div>
        <?php endif; ?>
    <?php endif; ?>

    <?php $isEdit = false; include __DIR__ . '/partials/document_form.php'; ?>
</div>

<script>
(function () {
    var box = document.getElementById('ocrStatus');
    if (!box) return;
    var fd = new FormData(); fd.append('id', box.dataset.id);
    fd.append('csrf', document.querySelector('input[name=csrf]').value);
    fetch('ocr.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.error) throw new Error(j.error);
            box.className = 'alert ' + (j.status === 'done' ? 'alert-success' : 'alert-warning');
            box.textContent = j.status === 'done'
                ? '📝 Text read from the scans (' + j.chars.toLocaleString() + ' characters) – the cutting is now searchable by its contents.'
                : '📝 OCR finished: ' + j.label + '. You can type the text on the Edit page.';
        })
        .catch(function (e) { box.className = 'alert alert-warning'; box.textContent = 'Could not read the text now (' + e.message + '). It will stay in the OCR queue on the dashboard.'; });
})();
</script>
</body>
</html>
