<?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
<?php if (!empty($success)): ?>
    <div class="alert alert-success">✅ <?= e($success) ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">❌ Please fix the following:
        <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
<?php if (!empty($notices)): ?>
    <div class="alert alert-warning">⚠ Some files were skipped:
        <ul><?php foreach ($notices as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
