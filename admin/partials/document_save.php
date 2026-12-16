<?php
/**
 * Validates the POSTed document form. Returns [$data, $errors].
 */
function read_document_form(): array
{
    $errors = [];
    $data = [
        'title'       => trim((string)($_POST['title'] ?? '')),
        'description' => trim((string)($_POST['description'] ?? '')),
        'author'      => trim((string)($_POST['author'] ?? '')),
        'theme'       => trim((string)($_POST['theme'] ?? '')),
        'newspaper'   => trim((string)($_POST['newspaper'] ?? '')),
        'upload_date' => trim((string)($_POST['date'] ?? '')),
    ];

    if ($data['title'] === '') {
        $errors[] = 'Title is required.';
    } elseif (mb_strlen($data['title']) > 255) {
        $errors[] = 'Title must be 255 characters or fewer.';
    }
    if (!valid_date($data['upload_date'])) {
        $errors[] = 'Please enter a valid publication date.';
    } elseif ($data['upload_date'] > date('Y-m-d')) {
        $errors[] = 'Publication date cannot be in the future.';
    }
    foreach (['author' => 150, 'theme' => 100, 'newspaper' => 100] as $f => $max) {
        if (mb_strlen($data[$f]) > $max) {
            $errors[] = ucfirst($f) . " must be $max characters or fewer.";
        }
    }
    // Store empty optional fields as NULL
    foreach (['description', 'author', 'theme', 'newspaper'] as $f) {
        if ($data[$f] === '') {
            $data[$f] = null;
        }
    }
    return [$data, $errors];
}

/** A POST bigger than post_max_size arrives with empty $_POST/$_FILES. */
function post_too_large(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)
        && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}
