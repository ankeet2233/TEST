<?php
/**
 * Small helper functions shared by public and admin pages.
 */

function config(string $key, $default = null)
{
    return $GLOBALS['config'][$key] ?? $default;
}

/** HTML-escape for output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/* ---------- Sessions & CSRF ---------- */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('KSLSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    start_secure_session();
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(419);
        exit('Your session has expired or the form is invalid. Please go back, reload the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    start_secure_session();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Highlight the search term inside already-escaped text. */
function hl(string $text, string $term): string
{
    if ($term === '') {
        return e($text);
    }
    $parts = preg_split('/(' . preg_quote($term, '/') . ')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    foreach ($parts as $i => $part) {
        $out .= $i % 2 ? '<mark>' . e($part) . '</mark>' : e($part);
    }
    return $out;
}

/* ---------- Documents & files ---------- */

/** Split the comma separated file_path column into a clean list. */
function document_files(?string $filePath): array
{
    $out = [];
    foreach (explode(',', (string)$filePath) as $f) {
        $f = basename(trim($f));          // never allow directory traversal
        if ($f !== '') {
            $out[] = $f;
        }
    }
    return $out;
}

function file_ext(string $file): string
{
    return strtolower(pathinfo($file, PATHINFO_EXTENSION));
}

function is_image_file(string $file): bool
{
    return in_array(file_ext($file), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
}

function upload_path(string $file): string
{
    return config('upload_dir') . basename($file);
}

/** First image of a document, or null if it only has PDFs. */
function document_cover(array $row): ?string
{
    foreach (document_files($row['file_path'] ?? '') as $f) {
        if (is_image_file($f)) {
            return $f;
        }
    }
    return null;
}

/** Theme / newspaper options = master list + anything already in the DB. */
function option_list(string $column, array $master): array
{
    if (!in_array($column, ['theme', 'newspaper'], true)) {
        return $master;
    }
    $values = $master;
    foreach (db_all("SELECT DISTINCT `$column` AS v FROM uploads WHERE `$column` IS NOT NULL AND `$column` <> ''") as $r) {
        $values[] = $r['v'];
    }
    $values = array_values(array_unique($values));
    natcasesort($values);
    return array_values($values);
}

function valid_date(?string $d): bool
{
    if (!$d) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function format_date(?string $d): string
{
    return valid_date($d) ? date('j M Y', strtotime($d)) : (string)$d;
}

/** Build a query string from the current GET params with overrides. */
function query_with(array $overrides): string
{
    $q = array_merge($_GET, $overrides);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($q);
}

/** Compact page list: 1 … 4 5 [6] 7 8 … 20 */
function page_window(int $page, int $total, int $radius = 2): array
{
    $pages = [];
    for ($i = 1; $i <= $total; $i++) {
        if ($i === 1 || $i === $total || abs($i - $page) <= $radius) {
            $pages[] = $i;
        } elseif (end($pages) !== '…') {
            $pages[] = '…';
        }
    }
    return $pages;
}

/**
 * Validate and store uploaded files from $_FILES[$field].
 * Returns [savedNames[], errors[]].
 */
function handle_uploads(string $field): array
{
    $saved = [];
    $errors = [];
    if (empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) {
        return [$saved, $errors];
    }

    $dir = config('upload_dir');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $allowed = config('allowed_mime');
    $maxBytes = config('max_file_mb') * 1024 * 1024;
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($name === '') {
            continue;
        }
        $err = $_FILES[$field]['error'][$i];
        $tmp = $_FILES[$field]['tmp_name'][$i];
        $size = $_FILES[$field]['size'][$i];
        $ext = file_ext($name);

        if ($err !== UPLOAD_ERR_OK) {
            $errors[] = $err === UPLOAD_ERR_INI_SIZE
                ? "$name: larger than this server's upload limit (" . ini_get('upload_max_filesize') . '). Ask IT to raise upload_max_filesize in php.ini.'
                : "$name: upload failed (error code $err" . ($err === UPLOAD_ERR_FORM_SIZE ? ', file too large' : '') . ').';
            continue;
        }
        if (!isset($allowed[$ext])) {
            $errors[] = "$name: file type .$ext is not allowed.";
            continue;
        }
        if ($size > $maxBytes) {
            $errors[] = "$name: larger than " . config('max_file_mb') . ' MB.';
            continue;
        }
        $mime = $finfo->file($tmp);
        if ($mime !== $allowed[$ext]) {
            $errors[] = "$name: content does not match its extension ($mime).";
            continue;
        }

        $newName = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (move_uploaded_file($tmp, $dir . $newName)) {
            $saved[] = $newName;
        } else {
            $errors[] = "$name: could not be saved on the server.";
        }
    }
    return [$saved, $errors];
}

/** Stream a document's files: a single file directly, several as a ZIP. */
function send_document_download(array $row): void
{
    $files = array_values(array_filter(
        document_files($row['file_path']),
        fn($f) => is_file(upload_path($f))
    ));
    if (!$files) {
        http_response_code(404);
        exit('No files found for this document.');
    }

    $slug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $row['title']), '-');
    $slug = substr($slug ?: 'document', 0, 60);

    if (count($files) === 1) {
        $path = upload_path($files[0]);
        header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . $slug . '.' . file_ext($files[0]) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    $tmp = tempnam(sys_get_temp_dir(), 'ksl');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        http_response_code(500);
        exit('Could not create the ZIP archive.');
    }
    foreach ($files as $n => $f) {
        $zip->addFile(upload_path($f), sprintf('%s-%02d.%s', $slug, $n + 1, file_ext($f)));
    }
    $zip->close();

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $slug . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}
