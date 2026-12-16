<?php
/**
 * Admin authentication guard. Include at the top of every admin page.
 */
require_once __DIR__ . '/bootstrap.php';

start_secure_session();

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    $idle = config('session_idle_minutes') * 60;
    if (is_admin() && isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', 'You were logged out after a period of inactivity.');
    }
    if (!is_admin()) {
        // admin pages live in /admin, login is admin/index.php
        header('Location: index.php');
        exit;
    }
    $_SESSION['last_seen'] = time();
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
