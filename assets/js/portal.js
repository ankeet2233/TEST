/* KSL Library Portal - shared public behaviour */
(function () {
    // ---- Dark mode (remembers choice, follows OS by default) ----
    var root = document.documentElement;
    function apply(t) {
        root.setAttribute('data-theme', t);
        var b = document.getElementById('themeToggle');
        if (b) b.textContent = t === 'dark' ? '☀ Light' : '🌙 Dark';
    }
    var saved = localStorage.getItem('ksl-theme');
    apply(saved || (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

    document.addEventListener('DOMContentLoaded', function () {
        apply(root.getAttribute('data-theme'));
        var toggle = document.getElementById('themeToggle');
        if (toggle) toggle.addEventListener('click', function () {
            var t = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            localStorage.setItem('ksl-theme', t);
            apply(t);
        });

        // ---- Back to top ----
        var top = document.getElementById('backToTop');
        if (top) {
            window.addEventListener('scroll', function () {
                top.style.display = window.scrollY > 500 ? 'block' : 'none';
            });
            top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
        }

        // ---- "/" focuses search ----
        var search = document.getElementById('search');
        if (search) document.addEventListener('keydown', function (e) {
            if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault(); search.focus();
            }
        });

        // ---- Auto-submit filters when a select/date changes ----
        document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
            el.addEventListener('change', function () { el.form.submit(); });
        });

        // ---- Copy buttons ----
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var src = document.querySelector(btn.getAttribute('data-copy'));
                var text = src ? (src.value || src.innerText) : btn.getAttribute('data-copy-text');
                navigator.clipboard.writeText(text).then(function () {
                    var old = btn.innerHTML; btn.innerHTML = '✔ Copied';
                    setTimeout(function () { btn.innerHTML = old; }, 1500);
                });
            });
        });

        // ---- Native share with copy fallback ----
        var share = document.getElementById('shareBtn');
        if (share) share.addEventListener('click', function () {
            if (navigator.share) {
                navigator.share({ title: document.title, url: location.href }).catch(function () {});
            } else {
                navigator.clipboard.writeText(location.href);
                share.textContent = '✔ Link copied';
            }
        });
    });
})();

/* Scroll to the first highlighted match in the OCR text */
document.addEventListener('DOMContentLoaded', function () {
    var m = document.querySelector('#ocrText mark');
    if (m) setTimeout(function () { m.scrollIntoView({ block: 'center', behavior: 'smooth' }); }, 400);
});
