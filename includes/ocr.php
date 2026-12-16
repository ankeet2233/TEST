<?php
/**
 * OCR: read the text out of scanned cuttings so it can be searched.
 *
 *  - Images are read with Tesseract (English + Nepali by default).
 *  - PDFs: the text layer is taken with pdftotext; scanned PDFs without text
 *    are rendered page by page with pdftoppm and read with Tesseract.
 *
 * Status values in uploads.ocr_status:
 *   pending  – waiting to be processed
 *   done     – text extracted
 *   empty    – processed, but no text found
 *   failed   – an error occurred (see the PHP error log)
 *   manual   – text typed/corrected by staff (never overwritten automatically)
 */

const OCR_STATUSES = [
    'pending' => 'Waiting',
    'done'    => 'Text found',
    'empty'   => 'No text found',
    'failed'  => 'Failed',
    'manual'  => 'Corrected by staff',
];

function ocr_available(): bool
{
    return config('ocr_enabled') && tool_available('tesseract_bin');
}

/** Configured OCR languages that are actually installed, e.g. "eng+nep". */
function ocr_languages(): string
{
    static $langs = null;
    if ($langs !== null) {
        return $langs;
    }
    $wanted = array_filter(explode('+', (string) config('ocr_langs')));
    [, $out] = run_tool('tesseract_bin', ['--list-langs'], 20);
    $installed = array_map('trim', explode("\n", $out));
    $use = array_values(array_intersect($wanted, $installed));
    return $langs = $use ? implode('+', $use) : 'eng';
}

function ocr_image(string $path): string
{
    [$code, $text] = run_tool('tesseract_bin', [$path, 'stdout', '-l', ocr_languages(), '--psm', '3'], (int)config('ocr_timeout'));
    if ($code !== 0) {
        throw new RuntimeException('tesseract exited with code ' . $code . ' for ' . basename($path));
    }
    return $text;
}

function ocr_pdf(string $path): string
{
    // 1) Text layer (born-digital PDFs)
    if (tool_available('pdftotext_bin')) {
        [$code, $text] = run_tool('pdftotext_bin', ['-layout', '-l', (string)config('ocr_max_pdf_pages'), '-enc', 'UTF-8', $path, '-'], 60);
        if ($code === 0 && mb_strlen(preg_replace('/\s+/u', '', $text)) > 40) {
            return $text;
        }
    }
    // 2) Scanned PDF: render pages and OCR them
    if (!tool_available('pdftoppm_bin')) {
        return '';
    }
    $dir = make_temp_dir();
    try {
        run_tool('pdftoppm_bin', ['-r', '200', '-gray', '-png', '-l', (string)config('ocr_max_pdf_pages'), $path, $dir . '/p'], (int)config('ocr_timeout'));
        $pages = glob($dir . '/p*.png') ?: [];
        sort($pages, SORT_NATURAL);
        $text = [];
        foreach ($pages as $p) {
            $text[] = ocr_image($p);
        }
        return implode("\n\f\n", $text);
    } finally {
        remove_dir($dir);
    }
}

/** Tidy OCR output: normalise whitespace, drop lines of pure noise. */
function ocr_clean(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $lines = [];
    foreach (explode("\n", $text) as $line) {
        $line = trim(preg_replace('/[ \t]+/u', ' ', $line));
        // keep blank lines (paragraphs) and lines with at least 2 letters/digits
        if ($line === '' || $line === "\f" || preg_match_all('/[\p{L}\p{N}]/u', $line) >= 2) {
            $lines[] = $line;
        }
    }
    return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
}

/**
 * Extract text from all files of a document and store it.
 * Returns the new status. $force re-reads documents corrected by staff too.
 */
function ocr_process_document(int $id, bool $force = false): string
{
    $row = db_one('SELECT id, file_path, ocr_status FROM uploads WHERE id = ?', [$id]);
    if (!$row) {
        throw new RuntimeException("Document $id not found");
    }
    if ($row['ocr_status'] === 'manual' && !$force) {
        return 'manual';
    }
    if (!ocr_available()) {
        throw new RuntimeException('Tesseract OCR is not installed or not reachable from PHP.');
    }
    @set_time_limit(0);

    $parts = [];
    $status = 'done';
    try {
        foreach (document_files($row['file_path']) as $file) {
            $path = upload_path($file);
            if (!is_file($path)) {
                continue;
            }
            $text = file_ext($file) === 'pdf' ? ocr_pdf($path) : (is_image_file($file) ? ocr_image($path) : '');
            $text = ocr_clean($text);
            if ($text !== '') {
                $parts[] = $text;
            }
        }
        if (!$parts) {
            $status = 'empty';
        }
    } catch (Throwable $e) {
        error_log("OCR failed for document $id: " . $e->getMessage());
        $status = 'failed';
    }

    db_query('UPDATE uploads SET ocr_text = ?, ocr_status = ?, ocr_updated_at = NOW() WHERE id = ?',
        [$parts ? implode("\n\n", $parts) : null, $status, $id]);
    return $status;
}

/** A short excerpt of $text around the first match of $term (plain text). */
function text_snippet(?string $text, string $term, int $radius = 90): ?string
{
    if (!$text || $term === '') {
        return null;
    }
    $pos = mb_stripos($text, $term);
    if ($pos === false) {
        return null;
    }
    $start = max(0, $pos - $radius);
    $snip = mb_substr($text, $start, mb_strlen($term) + 2 * $radius);
    $snip = preg_replace('/\s+/u', ' ', $snip);
    return ($start > 0 ? '…' : '') . trim($snip) . ($start + mb_strlen($snip) < mb_strlen($text) ? '…' : '');
}
