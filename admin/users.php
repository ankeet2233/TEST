<?php
/* Staff accounts and roles (administrators only). */
require_once __DIR__ . '/../includes/auth.php';
$me = require_login('admin');

$errors = [];

function admin_count(): int
{
    return (int) db_value("SELECT COUNT(*) FROM registration WHERE role = 'admin'");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $target = $id ? db_one('SELECT id, username, role FROM registration WHERE id = ?', [$id]) : null;

    if ($action === 'create') {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role     = $_POST['role'] ?? 'viewer';
        if (!preg_match('/^[A-Za-z0-9._@-]{3,50}$/', $username)) {
            $errors[] = 'Username must be 3–50 characters: letters, numbers, dot, dash, underscore or @.';
        } elseif (db_value('SELECT COUNT(*) FROM registration WHERE username = ?', [$username])) {
            $errors[] = "The username “{$username}” is already taken.";
        }
        if (!isset(ROLES[$role])) {
            $errors[] = 'Choose a valid role.';
        }
        if ($p = password_problem($password, $username)) {
            $errors[] = $p;
        }
        if (!$errors) {
            db_query('INSERT INTO registration (username, password, role) VALUES (?, ?, ?)',
                [$username, password_hash($password, PASSWORD_DEFAULT), $role]);
            global $conn;
            audit('user_create', null, "Created account “{$username}” as " . ROLES[$role]['label'], ['user_id' => $conn->insert_id, 'role' => $role]);
            flash('success', "Account “{$username}” created. Give them the password in person or by phone, not by email.");
            header('Location: users.php');
            exit;
        }
    } elseif (!$target) {
        $errors[] = 'Account not found.';
    } elseif ($action === 'role') {
        $role = $_POST['role'] ?? '';
        if (!isset(ROLES[$role])) {
            $errors[] = 'Choose a valid role.';
        } elseif ($target['role'] === 'admin' && $role !== 'admin' && admin_count() <= 1) {
            $errors[] = 'There must always be at least one administrator.';
        } elseif ($role !== $target['role']) {
            db_query('UPDATE registration SET role = ? WHERE id = ?', [$role, $id]);
            audit('user_update', null, "Changed “{$target['username']}” from " . ROLES[$target['role']]['label'] . ' to ' . ROLES[$role]['label'],
                  ['user_id' => $id, 'from' => $target['role'], 'to' => $role]);
            flash('success', "“{$target['username']}” is now " . ROLES[$role]['label'] . '.');
            header('Location: users.php');
            exit;
        }
    } elseif ($action === 'password') {
        $password = (string)($_POST['password'] ?? '');
        if ($p = password_problem($password, $target['username'])) {
            $errors[] = $p;
        } else {
            db_query('UPDATE registration SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            audit('user_update', null, "Reset the password of “{$target['username']}”", ['user_id' => $id]);
            flash('success', "Password for “{$target['username']}” changed.");
            header('Location: users.php');
            exit;
        }
    } elseif ($action === 'delete') {
        if ($id === (int)$me['id']) {
            $errors[] = 'You cannot delete your own account.';
        } elseif ($target['role'] === 'admin' && admin_count() <= 1) {
            $errors[] = 'You cannot delete the last administrator.';
        } else {
            db_query('DELETE FROM registration WHERE id = ?', [$id]);
            audit('user_delete', null, "Deleted account “{$target['username']}” (" . ROLES[$target['role']]['label'] . ')',
                  ['user_id' => $id, 'role' => $target['role']]);
            flash('success', "Account “{$target['username']}” deleted. Their past actions stay in the activity log.");
            header('Location: users.php');
            exit;
        }
    }
}

$users = db_all('SELECT r.id, r.username, r.role, r.created_at, r.last_login_at,
                        (SELECT COUNT(*) FROM uploads u WHERE u.created_by = r.id) AS uploads
                 FROM registration r ORDER BY FIELD(r.role, "admin", "editor", "viewer"), r.username');
$title = 'Staff Accounts';
include __DIR__ . '/partials/head.php';
?>
<div class="page-header">
    <div class="page-title">👥 Staff Accounts</div>
    <div class="page-sub">Who can sign in to the admin panel, and what they may do</div>
</div>

<div class="upload-card">
    <?php include __DIR__ . '/partials/alerts.php'; ?>

    <div class="role-grid">
        <?php foreach (ROLES as $key => $r): ?>
            <div class="role-card"><?= role_badge($key) ?><div style="margin-top:6px"><?= e($r['desc']) ?></div></div>
        <?php endforeach; ?>
    </div>

    <div class="table-scroll">
    <table class="data-table">
        <thead><tr><th>Username</th><th>Role</th><th>Last sign-in</th><th>Uploads</th><th>Change role</th><th>Reset password</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
            <tr>
                <td><strong><?= e($u['username']) ?></strong><?= $self ? ' <span class="muted">(you)</span>' : '' ?>
                    <div class="muted">since <?= e(date('j M Y', strtotime($u['created_at']))) ?></div></td>
                <td><?= role_badge($u['role']) ?></td>
                <td><?= $u['last_login_at'] ? e(date('j M Y, H:i', strtotime($u['last_login_at']))) : '<span class="muted">never</span>' ?></td>
                <td><a href="log.php?user=<?= (int)$u['id'] ?>"><?= (int)$u['uploads'] ?></a></td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <select name="role" aria-label="Role for <?= e($u['username']) ?>">
                            <?php foreach (ROLES as $key => $r): ?>
                                <option value="<?= e($key) ?>" <?= $u['role'] === $key ? 'selected' : '' ?>><?= e($r['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="small-btn light">Save</button>
                    </form>
                </td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <input type="password" name="password" placeholder="New password" autocomplete="new-password" aria-label="New password for <?= e($u['username']) ?>" required>
                        <button class="small-btn light">Set</button>
                    </form>
                </td>
                <td>
                    <?php if (!$self): ?>
                    <form method="post" class="inline-form" onsubmit="return confirm('Delete the account “<?= e(addslashes($u['username'])) ?>”? Their past actions stay in the activity log.')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="small-btn danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <h2 class="section-title" style="margin-top:30px">➕ Add a staff account</h2>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label for="nu">Username</label>
                <input id="nu" name="username" class="form-control" required pattern="[A-Za-z0-9._@\-]{3,50}" value="<?= e(($_POST['action'] ?? '') === 'create' ? ($_POST['username'] ?? '') : '') ?>">
            </div>
            <div class="form-group">
                <label for="nr">Role</label>
                <select id="nr" name="role" class="form-control">
                    <?php foreach (ROLES as $key => $r): ?>
                        <option value="<?= e($key) ?>" <?= $key === 'viewer' ? 'selected' : '' ?>><?= e($r['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full-width">
                <label for="np">Password</label>
                <input id="np" type="password" name="password" class="form-control" required minlength="10" autocomplete="new-password">
                <div class="hint">At least 10 characters with letters and numbers. They can change it later under “My Account”.</div>
            </div>
            <div class="form-group full-width"><button class="submit-btn">Create account</button></div>
        </div>
    </form>
</div>
</body>
</html>
