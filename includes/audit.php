<?php
/**
 * Activity log: who did what, when, from where.
 */

const AUDIT_ACTIONS = [
    'login'            => 'Signed in',
    'login_failed'     => 'Failed sign-in',
    'logout'           => 'Signed out',
    'document_upload'  => 'Uploaded document',
    'document_edit'    => 'Edited document',
    'document_delete'  => 'Deleted document',
    'ocr_run'          => 'Ran OCR',
    'ocr_edit'         => 'Corrected OCR text',
    'export_csv'       => 'Exported CSV',
    'user_create'      => 'Created account',
    'user_update'      => 'Changed account',
    'user_delete'      => 'Deleted account',
    'password_change'  => 'Changed own password',
];

/**
 * Record an action. $actor defaults to the signed-in user; pass
 * ['id' => null, 'username' => '…'] for failed logins or CLI scripts.
 */
function audit(string $action, ?int $documentId = null, string $summary = '', array $details = [], ?array $actor = null): void
{
    if ($actor === null && function_exists('current_user')) {
        $actor = current_user();
    }
    $actor = $actor ?? ['id' => null, 'username' => PHP_SAPI === 'cli' ? 'system (CLI)' : 'anonymous'];

    try {
        db_query(
            'INSERT INTO audit_log (user_id, username, action, document_id, summary, details, ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $actor['id'] !== null ? (int)$actor['id'] : null,
                mb_substr((string)$actor['username'], 0, 100),
                $action,
                $documentId,
                mb_substr($summary, 0, 500),
                $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                PHP_SAPI === 'cli' ? 'cli' : ($_SERVER['REMOTE_ADDR'] ?? ''),
            ]
        );
    } catch (Throwable $e) {
        // Never let logging break the action itself
        error_log('audit log failed: ' . $e->getMessage());
    }
}

/** Field-by-field differences between two document rows, for the edit log. */
function audit_diff(array $before, array $after, array $fields): array
{
    $diff = [];
    foreach ($fields as $f) {
        $old = $before[$f] ?? null;
        $new = $after[$f] ?? null;
        if ((string)$old !== (string)$new) {
            $diff[$f] = ['from' => $old, 'to' => $new];
        }
    }
    return $diff;
}
