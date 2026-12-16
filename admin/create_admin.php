<?php
/**
 * Create or reset an admin account from the command line:
 *   php admin/create_admin.php <username>
 * The password is read from the prompt (or ADMIN_PASSWORD env var).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/bootstrap.php';

$username = $argv[1] ?? '';
if ($username === '') {
    fwrite(STDERR, "Usage: php admin/create_admin.php <username>\n");
    exit(1);
}
$password = getenv('ADMIN_PASSWORD') ?: '';
if ($password === '') {
    echo 'Password (min 8 chars): ';
    system('stty -echo 2>/dev/null');
    $password = trim((string) fgets(STDIN));
    system('stty echo 2>/dev/null');
    echo "\n";
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}
$hash = password_hash($password, PASSWORD_DEFAULT);
// Works with old installs too, where username has no UNIQUE index
if (db_value('SELECT COUNT(*) FROM registration WHERE username = ?', [$username])) {
    db_query('UPDATE registration SET password = ? WHERE username = ?', [$hash, $username]);
} else {
    db_query('INSERT INTO registration (username, password) VALUES (?, ?)', [$username, $hash]);
}
echo "Admin '$username' saved.\n";
