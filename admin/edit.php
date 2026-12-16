<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('editor');
require_once __DIR__ . '/partials/document_save.php';

$id  = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$doc = $id ? db_one('SELECT * FROM uploads WHERE id = ?', [$id]) : null;
if (!$doc) {
    flash('danger', 'Document not found.');
    header('Location: documents.php');
    exit;
}

$errors  = [];
$notices = [];
$success = '';

if (post_too_large()) {
    $errors[] = 'The upload is larger than the server allows (' . ini_get('post_max_size') . ').';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    [$data, $errors] = read_document_form();

    $current = document_files($doc['file_path']);
    $remove  = array_intersect($current, array_map('basename', (array)($_POST['remove_files'] ?? [])));
    $keep    = array_values(array_diff($current, $remove));

    if (!$errors) {
        [$added, $notices] = handle_uploads('files');
        $final = array_merge($keep, $added);

        if (!$final) {
            // Don't leave a document without files; roll back the new uploads
            foreach ($added as $f) {
                @unlink(upload_path($f));
            }
            $errors[] = 'A document must keep at least one file.';
        } else {
            db_query(
                'UPDATE uploads SET title = ?, description = ?, theme = ?, newspaper = ?, upload_date = ?, author = ?, file_path = ?, updated_by = ?
                 WHERE id = ?',
                [$data['title'], $data['description'], $data['theme'], $data['newspaper'],
                 $data['upload_date'], $data['author'], implode(',', $final), (int)$me['id'], $id]
            );
            foreach ($remove as $f) {
                remove_upload_file($f);
            }
            // OCR text corrected by hand?
            $ocrText = str_replace("\r\n", "\n", trim((string)($_POST['ocr_text'] ?? '')));
            if (isset($_POST['ocr_text']) && md5((string)$doc['ocr_text']) === ($_POST['ocr_original'] ?? '')
                && $ocrText !== trim(str_replace("\r\n", "\n", (string)$doc['ocr_text']))) {
                db_query("UPDATE uploads SET ocr_text = ?, ocr_status = 'manual', ocr_updated_at = NOW() WHERE id = ?",
                    [$ocrText !== '' ? $ocrText : null, $id]);
                audit('ocr_edit', $id, 'Corrected the text of “' . $data['title'] . '”',
                      ['chars_before' => mb_strlen((string)$doc['ocr_text']), 'chars_after' => mb_strlen($ocrText)]);
            }
            $changes = audit_diff($doc, $data, ['title', 'description', 'theme', 'newspaper', 'author', 'upload_date']);
            if ($added) {
                $changes['files_added'] = $added;
            }
            if ($remove) {
                $changes['files_removed'] = array_values($remove);
            }
            if ($changes) {
                audit('document_edit', $id, 'Edited “' . $data['title'] . '”: ' . implode(', ', array_keys($changes)), $changes);
            }
            if ($added || $remove) {
                foreach ($added as $f) {
                    make_thumbnail($f);
                }
                $fresh = db_value('SELECT ocr_status FROM uploads WHERE id = ?', [$id]);
                if ($fresh !== 'manual') {
                    db_query("UPDATE uploads SET ocr_status = 'pending' WHERE id = ?", [$id]);
                }
            }
            flash('success', 'Document “' . $data['title'] . '” updated.');
            if ($notices) {
                foreach ($notices as $n) {
                    flash('warning', $n);
                }
            }
            header('Location: edit.php?id=' . $id);
            exit;
        }
    }
    $doc = array_merge($doc, $data);   // keep what the admin typed
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Edit Document</title>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="css/nepali.datepicker.v5.0.6.min.css" rel="stylesheet">
<link href="css/admin-forms.css?v=2" rel="stylesheet">
</head>
<body>

<div class="page-header">
    <div class="page-title">✏️ Edit Document</div>
    <div class="page-sub">
        <a href="documents.php">← Back to documents</a> ·
        <a href="../view.php?id=<?= (int)$id ?>" target="_blank" rel="noopener">View on public site</a>
    </div>
</div>

<div class="upload-card">
    <?php include __DIR__ . '/partials/alerts.php'; ?>
    <?php $isEdit = true; include __DIR__ . '/partials/document_form.php'; ?>
</div>

</body>
</html>
