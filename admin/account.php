<?php
/* Change your own password (all roles). */
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('viewer');

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $current = (string)($_POST['current'] ?? '');
    $new     = (string)($_POST['new'] ?? '');
    $repeat  = (string)($_POST['repeat'] ?? '');
    $hash    = db_value('SELECT password FROM registration WHERE id = ?', [$me['id']]);

    if (!password_verify($current, (string)$hash)) {
        $errors[] = 'Your current password is wrong.';
    } elseif ($new !== $repeat) {
        $errors[] = 'The two new passwords do not match.';
    } elseif ($p = password_problem($new, $me['username'])) {
        $errors[] = $p;
    } else {
        db_query('UPDATE registration SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        audit('password_change', null, 'Changed own password');
        $success = 'Your password has been changed.';
    }
}

$recent = db_all('SELECT action, summary, ip, created_at FROM audit_log WHERE user_id = ? ORDER BY id DESC LIMIT 10', [$me['id']]);
$title = 'My Account';
include __DIR__ . '/partials/head.php';
?>
<div class="page-header">
    <div class="page-title">🙍 My Account</div>
    <div class="page-sub">Signed in as <strong><?= e($me['username']) ?></strong> · <?= role_badge($me['role']) ?></div>
</div>

<div class="upload-card">
    <?php include __DIR__ . '/partials/alerts.php'; ?>
    <h2 class="section-title">Change password</h2>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group full-width">
                <label for="cur">Current password</label>
                <input id="cur" type="password" name="current" class="form-control" required autocomplete="current-password">
            </div>
            <div class="form-group">
                <label for="new">New password</label>
                <input id="new" type="password" name="new" class="form-control" required minlength="10" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="rep">Repeat new password</label>
                <input id="rep" type="password" name="repeat" class="form-control" required minlength="10" autocomplete="new-password">
            </div>
            <div class="form-group full-width"><button class="submit-btn">Change password</button></div>
        </div>
    </form>

    <h2 class="section-title" style="margin-top:30px">Your recent activity</h2>
    <p class="muted">If you see a sign-in you don't recognise, change your password and tell an administrator.</p>
    <table class="data-table">
        <thead><tr><th>When</th><th>What</th><th>From</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
            <tr><td><?= e(date('j M Y, H:i', strtotime($r['created_at']))) ?></td><td><?= e($r['summary'] ?: (AUDIT_ACTIONS[$r['action']] ?? $r['action'])) ?></td><td class="muted"><?= e($r['ip']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
