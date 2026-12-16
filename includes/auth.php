<?php
/**
 * Staff authentication and role-based permissions.
 *
 * Roles (each includes the rights of the ones below it):
 *   admin  – everything, plus managing staff accounts and reading the audit log
 *   editor – upload, edit and delete documents, run OCR
 *   viewer – read-only access to the admin panel (browse, view, download, export)
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/audit.php';

start_secure_session();

const ROLES = [
    'viewer' => ['level' => 1, 'label' => 'Viewer', 'desc' => 'Read-only: browse, view, download and export documents'],
    'editor' => ['level' => 2, 'label' => 'Editor', 'desc' => 'Viewer rights + upload, edit and delete documents, run OCR'],
    'admin'  => ['level' => 3, 'label' => 'Administrator', 'desc' => 'Editor rights + manage staff accounts and read the activity log'],
];

/** The signed-in staff member (re-read from the database on every request). */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['admin_id'])) {
        $user = db_one('SELECT id, username, role FROM registration WHERE id = ?', [(int)$_SESSION['admin_id']]);
        if ($user && !isset(ROLES[$user['role']])) {
            $user['role'] = 'viewer';
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Does the current user have at least $role? */
function can(string $role): bool
{
    $u = current_user();
    return $u && ROLES[$u['role']]['level'] >= ROLES[$role]['level'];
}

/**
 * Guard for admin pages. Redirects to the login page when signed out,
 * shows 403 when the role is too low.
 */
function require_login(string $role = 'viewer'): array
{
    $idle = config('session_idle_minutes') * 60;
    if (!empty($_SESSION['admin_id']) && isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', 'You were logged out after a period of inactivity.');
    }

    $user = current_user();
    if (!$user) {
        // Account deleted while signed in, or not signed in at all
        unset($_SESSION['admin_id'], $_SESSION['username']);
        header('Location: index.php');
        exit;
    }
    $_SESSION['last_seen'] = time();

    if (!can($role)) {
        forbidden('This page needs the ' . ROLES[$role]['label'] . ' role. You are signed in as ' . ROLES[$user['role']]['label'] . '.');
    }
    return $user;
}

/** @deprecated use require_login() */
function require_admin(): array
{
    return require_login('viewer');
}

function forbidden(string $message): void
{
    http_response_code(403);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Not allowed</title>',
         '<div style="font-family:system-ui,sans-serif;max-width:520px;margin:80px auto;padding:30px;border-radius:14px;background:#fff3f2;color:#8a1c12">',
         '<h2 style="margin-top:0">🔒 Not allowed</h2><p>', e($message), '</p>',
         '<p><a href="admin_dashboard.php" target="_top">← Back to the dashboard</a></p></div>';
    exit;
}

function role_badge(string $role): string
{
    $colors = ['admin' => '#7b1fa2', 'editor' => '#1565c0', 'viewer' => '#546e7a'];
    return '<span style="background:' . ($colors[$role] ?? '#546e7a') . ';color:#fff;border-radius:20px;padding:2px 10px;font-size:12px;font-weight:600">'
        . e(ROLES[$role]['label'] ?? $role) . '</span>';
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Number of failed logins from this IP (or for this username) in the lock window. */
function recent_failed_logins(string $username): int
{
    $since = date('Y-m-d H:i:s', time() - config('login_lock_minutes') * 60);
    return (int) db_value(
        'SELECT COUNT(*) FROM login_attempts WHERE attempted_at > ? AND (ip = ? OR username = ?)',
        [$since, client_ip(), $username]
    );
}

function record_failed_login(string $username): void
{
    db_query('INSERT INTO login_attempts (ip, username, attempted_at) VALUES (?, ?, NOW())',
        [client_ip(), substr($username, 0, 100)]);
}

function clear_failed_logins(string $username): void
{
    db_query('DELETE FROM login_attempts WHERE ip = ? OR username = ?', [client_ip(), $username]);
}

/** Password rules used when creating or changing passwords. */
function password_problem(string $password, string $username = ''): ?string
{
    if (strlen($password) < 10) {
        return 'Password must be at least 10 characters.';
    }
    if ($username !== '' && stripos($password, $username) !== false) {
        return 'Password must not contain the username.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain both letters and numbers.';
    }
    return null;
}
