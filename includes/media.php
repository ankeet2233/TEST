<?php
/**
 * Thumbnails and calls to external programs (pdftoppm, tesseract, pdftotext).
 */

/* ---------- External programs ---------- */

function shell_available(): bool
{
    static $ok = null;
    if ($ok === null) {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        $ok = function_exists('exec') && !in_array('exec', $disabled, true);
    }
    return $ok;
}

/** Is the program usable? Result is cached for the request. */
function tool_available(string $configKey): bool
{
    static $cache = [];
    if (!isset($cache[$configKey])) {
        $cache[$configKey] = false;
        if (shell_available()) {
            $out = [];
            $code = 1;
            @exec(escapeshellarg(config($configKey)) . ' -v 2>&1', $out, $code);
            if ($code !== 0) {   // tesseract uses --version
                @exec(escapeshellarg(config($configKey)) . ' --version 2>&1', $out, $code);
            }
            $cache[$configKey] = $code === 0;
        }
    }
    return $cache[$configKey];
}

/**
 * Run a program with arguments (each escaped). Returns [exitCode, stdout].
 * Stderr is discarded. A timeout is applied when the `timeout` command exists.
 */
function run_tool(string $configKey, array $args, ?int $timeout = null): array
{
    $cmd = escapeshellarg(config($configKey));
    foreach ($args as $a) {
        $cmd .= ' ' . escapeshellarg($a);
    }
    if ($timeout && DIRECTORY_SEPARATOR === '/' && is_executable('/usr/bin/timeout')) {
        $cmd = '/usr/bin/timeout ' . (int)$timeout . ' ' . $cmd;
    }
    $cmd .= DIRECTORY_SEPARATOR === '/' ? ' 2>/dev/null' : ' 2>NUL';
    $out = [];
    $code = 1;
    exec($cmd, $out, $code);
    return [$code, implode("\n", $out)];
}

function make_temp_dir(): string
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ksl_' . bin2hex(random_bytes(6));
    mkdir($dir, 0700);
    return $dir;
}

function remove_dir(string $dir): void
{
    foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
        is_dir($f) ? remove_dir($f) : @unlink($f);
    }
    @rmdir($dir);
}

/* ---------- Thumbnails ---------- */

function thumb_dir(): string
{
    return config('upload_dir') . 'thumbs/';
}

function thumb_format(): string
{
    return function_exists('imagewebp') ? 'webp' : 'jpg';
}

function thumb_name(string $file): string
{
    return basename($file) . '.' . thumb_format();
}

/** Load an image with GD, applying the camera's EXIF rotation. */
function gd_load_image(string $path)
{
    $type = @exif_imagetype($path);
    switch ($type) {
        case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($path); break;
        case IMAGETYPE_PNG:  $img = @imagecreatefrompng($path); break;
        case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false; break;
        case IMAGETYPE_GIF:  $img = @imagecreatefromgif($path); break;
        default: return false;
    }
    if ($img && $type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($path);
        $rotate = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if ($rotate) {
            $rotated = imagerotate($img, $rotate, 0);
            if ($rotated) {
                imagedestroy($img);
                $img = $rotated;
            }
        }
    }
    return $img;
}

/** Create (or re-create) the thumbnail of one uploaded file. Returns the thumb name or null. */
function make_thumbnail(string $file): ?string
{
    if (!extension_loaded('gd')) {
        return null;
    }
    $src = upload_path($file);
    if (!is_file($src)) {
        return null;
    }
    if (!is_dir(thumb_dir())) {
        @mkdir(thumb_dir(), 0755, true);
    }
    $oldLimit = ini_get('memory_limit');
    if ((int)$oldLimit > 0 && (int)$oldLimit < 512) {
        @ini_set('memory_limit', '512M');   // a 12-megapixel photo needs ~150 MB in GD
    }

    $tmpDir = null;
    try {
        if (file_ext($file) === 'pdf') {
            if (!tool_available('pdftoppm_bin')) {
                return null;
            }
            $tmpDir = make_temp_dir();
            [$code] = run_tool('pdftoppm_bin', ['-f', '1', '-l', '1', '-png', '-scale-to', (string)(config('thumb_width') * 2), $src, $tmpDir . '/p'], 60);
            $pages = glob($tmpDir . '/p*.png');
            if ($code !== 0 || !$pages) {
                return null;
            }
            $img = @imagecreatefrompng($pages[0]);
        } else {
            $img = gd_load_image($src);
        }
        if (!$img) {
            return null;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $tw = min((int)config('thumb_width'), $w);
        $th = (int) round($h * $tw / $w);
        $th = min($th, $tw * 2);                      // very tall scans: keep the top part
        $srcH = (int) round($th * $w / $tw);

        $thumb = imagecreatetruecolor($tw, $th);
        imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));   // white behind transparent PNGs
        imagecopyresampled($thumb, $img, 0, 0, 0, 0, $tw, $th, $w, $srcH);
        imagedestroy($img);

        $dest = thumb_dir() . thumb_name($file);
        $ok = thumb_format() === 'webp'
            ? imagewebp($thumb, $dest, (int)config('thumb_quality'))
            : imagejpeg($thumb, $dest, (int)config('thumb_quality'));
        imagedestroy($thumb);
        return $ok ? thumb_name($file) : null;
    } catch (Throwable $e) {
        error_log("thumbnail failed for $file: " . $e->getMessage());
        return null;
    } finally {
        if ($tmpDir) {
            remove_dir($tmpDir);
        }
        @ini_set('memory_limit', $oldLimit);
    }
}

/**
 * URL of a file's thumbnail for use in <img src>, relative to the site root.
 * Missing thumbnails are generated on the fly (a few per request); until then
 * images fall back to the original file and PDFs to null (show an icon).
 */
function thumb_url(string $file, string $base = ''): ?string
{
    static $budget = null;
    $budget = $budget ?? (int) config('thumb_lazy_per_request');

    $name = thumb_name($file);
    if (!is_file(thumb_dir() . $name) && $budget > 0 && is_file(upload_path($file))) {
        $budget--;
        make_thumbnail($file);
    }
    if (is_file(thumb_dir() . $name)) {
        return $base . config('upload_url') . 'thumbs/' . rawurlencode($name) . '?v=' . filemtime(thumb_dir() . $name);
    }
    return is_image_file($file) ? $base . config('upload_url') . rawurlencode($file) : null;
}

/** Thumbnail for a document card: first image, else first PDF page. */
function document_thumb(array $row, string $base = ''): ?string
{
    $files = document_files($row['file_path'] ?? '');
    $cover = document_cover($row) ?? ($files[0] ?? null);
    return $cover ? thumb_url($cover, $base) : null;
}

/** Delete an uploaded file and its thumbnail. */
function remove_upload_file(string $file): void
{
    foreach ([upload_path($file), thumb_dir() . thumb_name($file)] as $p) {
        if (is_file($p)) {
            @unlink($p);
        }
    }
}

/** Called after an upload/edit: build thumbnails and queue the document for OCR. */
function after_document_saved(int $id, array $newFiles): void
{
    foreach ($newFiles as $f) {
        make_thumbnail($f);
    }
    db_query("UPDATE uploads SET ocr_status = 'pending' WHERE id = ?", [$id]);
}
