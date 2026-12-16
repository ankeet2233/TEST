<?php
/**
 * Shared upload / edit form.
 * Expects: $doc (array of current values), $isEdit (bool), $errors, $notices
 */
$themeOptions = option_list('theme', THEMES);
$paperOptions = option_list('newspaper', NEWSPAPERS);
$existing     = $isEdit ? document_files($doc['file_path'] ?? '') : [];
?>
<form method="POST" enctype="multipart/form-data" id="docForm" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= config('max_file_mb') * 1024 * 1024 ?>">

    <div class="form-grid">
        <div class="form-group full-width">
            <label for="title">Document Title *</label>
            <input type="text" id="title" name="title" class="form-control" maxlength="255"
                   placeholder="Enter document title..." value="<?= e($doc['title'] ?? '') ?>" required>
        </div>

        <div class="form-group full-width">
            <label for="description">Summary / Notes (optional)</label>
            <textarea id="description" name="description" class="form-control" rows="3"
                      placeholder="Short summary, key legal issues, case names… (searchable)"><?= e($doc['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group full-width">
            <label for="author">Author (optional)</label>
            <input type="text" id="author" name="author" class="form-control" maxlength="150"
                   placeholder="Enter author name..." value="<?= e($doc['author'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="theme">Theme</label>
            <select name="theme" id="theme">
                <option value="">Select Theme</option>
                <?php foreach ($themeOptions as $opt): ?>
                    <option <?= ($doc['theme'] ?? '') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="hint">Type to search, or type a new theme and press Enter.</div>
        </div>

        <div class="form-group">
            <label for="newspaper">Newspaper</label>
            <select name="newspaper" id="newspaper">
                <option value="">Select Newspaper</option>
                <?php foreach ($paperOptions as $opt): ?>
                    <option <?= ($doc['newspaper'] ?? '') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="hint">Type a new newspaper name and press Enter to add it.</div>
        </div>

        <div class="form-group full-width">
            <label for="date">Publication Date *</label>
            <div class="date-row">
                <div>
                    <small>AD (English)</small>
                    <input type="date" id="date" name="date" class="form-control" max="<?= date('Y-m-d') ?>"
                           value="<?= e($doc['upload_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div>
                    <small>BS (Nepali) – picks the AD date automatically</small>
                    <input type="text" id="date_bs" class="form-control" placeholder="YYYY-MM-DD (BS)" autocomplete="off">
                </div>
            </div>
        </div>

        <?php if ($existing): ?>
        <div class="form-group full-width">
            <label>Current Files</label>
            <ul class="file-list">
                <?php foreach ($existing as $f): ?>
                    <li>
                        <?php if (is_image_file($f)): ?>
                            <img src="<?= e(thumb_url($f, '../')) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <div class="pdf">PDF</div>
                        <?php endif; ?>
                        <a href="uploads/<?= e($f) ?>" target="_blank" rel="noopener"><?= e($f) ?></a>
                        <label class="del"><input type="checkbox" name="remove_files[]" value="<?= e($f) ?>"> Remove</label>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="form-group full-width">
            <label for="files"><?= $isEdit ? 'Add More Files' : 'Upload Files *' ?></label>
            <div class="file-upload">
                <div class="file-upload-icon">📁</div>
                <div class="file-upload-title">Drag &amp; Drop Files Here or Click to Browse</div>
                <div class="file-upload-sub">Allowed: JPG, PNG, WEBP &amp; PDF · max <?= (int)config('max_file_mb') ?> MB each</div>
                <input type="file" id="files" name="files[]" class="file-input" multiple
                       accept=".jpg,.jpeg,.png,.pdf,.webp,image/jpeg,image/png,image/webp,application/pdf" <?= $isEdit ? '' : 'required' ?>>
            </div>
            <ul class="file-list" id="newFiles" aria-live="polite"></ul>
        </div>

        <?php if ($isEdit): ?>
        <div class="form-group full-width">
            <label for="ocr_text">Text of the cutting (OCR) – <span class="ocr-badge ocr-<?= e($doc['ocr_status'] ?? 'pending') ?>"><?= e(OCR_STATUSES[$doc['ocr_status'] ?? 'pending'] ?? '') ?></span></label>
            <textarea id="ocr_text" name="ocr_text" class="form-control ocr-area" rows="8"
                      placeholder="No text yet. Run OCR, or type/paste the text of the cutting here."><?= e($doc['ocr_text'] ?? '') ?></textarea>
            <input type="hidden" name="ocr_original" value="<?= e(md5((string)($doc['ocr_text'] ?? ''))) ?>">
            <div class="hint">
                This text is what visitors' searches match inside the scan. Correct mistakes here — corrected text is kept and never overwritten automatically.
                <?php if (ocr_available()): ?>
                    <button type="button" class="link-btn" id="rerunOcr" data-id="<?= (int)$doc['id'] ?>">↻ Read the text from the scans again</button>
                <?php else: ?>
                    <br><strong>OCR is not installed on this server</strong> – see the README to install Tesseract.
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="form-group full-width btn-row">
            <button type="submit" class="submit-btn"><?= $isEdit ? 'Save Changes' : 'Upload Document' ?></button>
            <?php if ($isEdit): ?>
                <a href="documents.php" class="btn-secondary">Cancel</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<script src="js/nepali.datepicker.v5.0.6.min.js"></script>
<script>
$(function () {
    /* Select2 with "tags" so admins can add a new theme / newspaper on the fly */
    $('#theme').select2({ placeholder: 'Select Theme', allowClear: true, tags: true, width: '100%' });
    $('#newspaper').select2({ placeholder: 'Select Newspaper', allowClear: true, tags: true, width: '100%' });

    /* ---------- Nepali (BS) <-> English (AD) date sync ---------- */
    var ad = document.getElementById('date'), bs = document.getElementById('date_bs');
    function adToBs() {
        try { bs.value = ad.value ? NepaliFunctions.AD2BS(ad.value, 'YYYY-MM-DD', 'YYYY-MM-DD') : ''; } catch (e) {}
    }
    if (window.NepaliFunctions && bs.NepaliDatePicker) {
        bs.NepaliDatePicker({
            dateFormat: 'YYYY-MM-DD', miniEnglishDates: true, ndpYear: true, ndpMonth: true,
            onSelect: function (d) {
                try { ad.value = NepaliFunctions.BS2AD(d.value, 'YYYY-MM-DD', 'YYYY-MM-DD'); } catch (e) {}
            }
        });
        bs.addEventListener('change', function () {
            if (/^\d{4}-\d{2}-\d{2}$/.test(bs.value)) {
                try { ad.value = NepaliFunctions.BS2AD(bs.value, 'YYYY-MM-DD', 'YYYY-MM-DD'); } catch (e) {}
            }
        });
        ad.addEventListener('change', adToBs);
        adToBs();
    } else {
        bs.closest('div').style.display = 'none';
    }

    /* ---------- Drag & drop with previews ---------- */
    var box = document.querySelector('.file-upload'),
        input = document.getElementById('files'),
        list = document.getElementById('newFiles'),
        maxBytes = <?= (int)config('max_file_mb') ?> * 1024 * 1024,
        allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        store = new DataTransfer();

    function render() {
        list.innerHTML = '';
        Array.from(store.files).forEach(function (f, i) {
            var li = document.createElement('li');
            if (f.type.indexOf('image/') === 0) {
                var img = document.createElement('img');
                img.src = URL.createObjectURL(f); img.onload = function () { URL.revokeObjectURL(img.src); };
                li.appendChild(img);
            } else {
                var p = document.createElement('div'); p.className = 'pdf'; p.textContent = 'PDF'; li.appendChild(p);
            }
            li.appendChild(document.createTextNode(f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB)'));
            var rm = document.createElement('button');
            rm.type = 'button'; rm.className = 'remove'; rm.textContent = '×'; rm.title = 'Remove';
            rm.onclick = function () {
                var dt = new DataTransfer();
                Array.from(store.files).forEach(function (g, j) { if (j !== i) dt.items.add(g); });
                store = dt; input.files = store.files; render();
            };
            li.appendChild(rm);
            list.appendChild(li);
        });
    }
    function add(files) {
        var rejected = [];
        Array.from(files).forEach(function (f) {
            var ext = f.name.split('.').pop().toLowerCase();
            if (allowed.indexOf(ext) === -1) rejected.push(f.name + ' (type not allowed)');
            else if (f.size > maxBytes) rejected.push(f.name + ' (too large)');
            else store.items.add(f);
        });
        input.files = store.files;
        render();
        if (rejected.length) alert('These files were skipped:\n' + rejected.join('\n'));
    }

    input.addEventListener('change', function () { add(Array.from(input.files)); });
    ['dragenter', 'dragover'].forEach(function (ev) {
        box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.add('dragging'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.remove('dragging'); });
    });
    box.addEventListener('drop', function (e) { add(e.dataTransfer.files); });

    /* Mark existing files for removal */
    document.querySelectorAll('input[name="remove_files[]"]').forEach(function (c) {
        c.addEventListener('change', function () { c.closest('li').classList.toggle('marked', c.checked); });
    });

    /* Re-run OCR (edit page) */
    var rerun = document.getElementById('rerunOcr');
    if (rerun) rerun.addEventListener('click', function () {
        if (!confirm('Read the text from the scans again? This replaces the text below, including any corrections.')) return;
        rerun.disabled = true; rerun.textContent = '⏳ Reading text… (can take a minute)';
        var fd = new FormData(); fd.append('id', rerun.dataset.id); fd.append('force', '1');
        fd.append('csrf', document.querySelector('input[name=csrf]').value);
        fetch('ocr.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.error) throw new Error(j.error);
                location.reload();
            })
            .catch(function (e) { alert('OCR failed: ' + e.message); rerun.disabled = false; rerun.textContent = '↻ Try again'; });
    });

    /* Client-side check + prevent double submit */
    document.getElementById('docForm').addEventListener('submit', function (e) {
        var form = this;
        if (!form.title.value.trim() || !ad.value) {
            e.preventDefault(); alert('Please fill in the title and publication date.'); return;
        }
        if (input.required && !input.files.length) {
            e.preventDefault(); alert('Please choose at least one file.'); return;
        }
        var btn = form.querySelector('.submit-btn'); btn.disabled = true; btn.textContent = 'Saving…';
    });
});
</script>
