/*
 * KSL PDF viewer – renders PDFs with Mozilla PDF.js so they look and behave
 * the same in every browser (including phones, which often can't show PDFs inline).
 *
 * Markup:  <div class="pdfjs" data-pdf="url/to/file.pdf" data-name="Download name">
 *              …fallback content (shown if PDF.js can't load)…
 *          </div>
 */
const PDFJS_VERSION = '6.5.438';
const CDN = `https://cdn.jsdelivr.net/npm/pdfjs-dist@${PDFJS_VERSION}/legacy/build/`;

let pdfjsLib;
try {
    pdfjsLib = await import(CDN + 'pdf.min.mjs');
    pdfjsLib.GlobalWorkerOptions.workerSrc = CDN + 'pdf.worker.min.mjs';
} catch (e) {
    console.warn('PDF.js could not be loaded; using the browser\'s own PDF display.', e);
}

const ZOOM_STEPS = [0.5, 0.75, 1, 1.25, 1.5, 2, 3];

function el(tag, attrs = {}, text = '') {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) n.setAttribute(k, v);
    if (text) n.textContent = text;
    return n;
}

async function mount(box) {
    const url = box.dataset.pdf;
    const fallback = box.innerHTML;
    let pdf;
    try {
        pdf = await pdfjsLib.getDocument({ url, isEvalSupported: false }).promise;
    } catch (e) {
        console.warn('PDF.js failed for', url, e);
        return; // keep the fallback markup
    }

    // ---------- toolbar ----------
    const bar = el('div', { class: 'pdfjs-toolbar', role: 'toolbar', 'aria-label': 'PDF controls' });
    const prev = el('button', { type: 'button', title: 'Previous page', 'aria-label': 'Previous page' }, '‹');
    const next = el('button', { type: 'button', title: 'Next page', 'aria-label': 'Next page' }, '›');
    const pageInput = el('input', { type: 'number', min: 1, max: pdf.numPages, value: 1, 'aria-label': 'Page number' });
    const pageCount = el('span', {}, `of ${pdf.numPages}`);
    const zoomOut = el('button', { type: 'button', title: 'Zoom out', 'aria-label': 'Zoom out' }, '−');
    const zoomLabel = el('span', { 'aria-live': 'polite' }, '');
    const zoomIn = el('button', { type: 'button', title: 'Zoom in', 'aria-label': 'Zoom in' }, '+');
    const fit = el('button', { type: 'button', title: 'Fit to width' }, '↔ Fit');
    const full = el('button', { type: 'button', title: 'Full screen' }, '⛶');
    const open = el('a', { href: url, target: '_blank', rel: 'noopener', title: 'Open the original PDF' }, 'Open ↗');
    bar.append(prev, pageInput, pageCount, next, el('span', { class: 'spacer' }), zoomOut, zoomLabel, zoomIn, fit, full, open);

    const pagesBox = el('div', { class: 'pdfjs-pages', tabindex: '0', 'aria-label': 'PDF pages' });
    box.innerHTML = '';
    box.append(bar, pagesBox);

    // ---------- pages ----------
    const pages = [];
    for (let i = 1; i <= pdf.numPages; i++) {
        const p = await pdf.getPage(i);
        const div = el('div', { class: 'pdfjs-page', 'data-page': i, 'aria-label': `Page ${i}` });
        pagesBox.append(div);
        pages.push({ page: p, div, renderedScale: 0, task: null });
    }

    let scale = 1;
    let userZoomed = false;
    const baseWidth = pages[0].page.getViewport({ scale: 1 }).width;
    const fitScale = () => Math.max(0.3, (pagesBox.clientWidth - 30) / baseWidth);

    function layout() {
        for (const p of pages) {
            const vp = p.page.getViewport({ scale });
            p.div.style.width = vp.width + 'px';
            p.div.style.height = vp.height + 'px';
        }
        zoomLabel.textContent = Math.round(scale * 100) + '%';
        pages.forEach(p => { if (isVisible(p.div)) render(p); });
    }

    async function render(p) {
        if (p.renderedScale === scale) return;
        if (p.task) { p.task.cancel(); p.task = null; }
        const ratio = window.devicePixelRatio || 1;
        const vp = p.page.getViewport({ scale: scale * ratio });
        const canvas = el('canvas');
        canvas.width = Math.floor(vp.width);
        canvas.height = Math.floor(vp.height);
        const want = scale;
        p.task = p.page.render({ canvasContext: canvas.getContext('2d'), viewport: vp });
        try {
            await p.task.promise;
            if (want !== scale) return;
            p.div.replaceChildren(canvas);
            p.renderedScale = want;
        } catch (e) { /* cancelled by a newer render */ }
        p.task = null;
    }

    function isVisible(div) {
        const a = div.getBoundingClientRect(), b = pagesBox.getBoundingClientRect();
        return a.bottom > b.top - 600 && a.top < b.bottom + 600;
    }

    const io = new IntersectionObserver(entries => {
        for (const en of entries) if (en.isIntersecting) render(pages[en.target.dataset.page - 1]);
    }, { root: pagesBox, rootMargin: '600px 0px' });
    pages.forEach(p => io.observe(p.div));

    function currentPage() {
        const top = pagesBox.scrollTop + pagesBox.clientHeight / 3;
        let n = 1;
        for (const p of pages) if (p.div.offsetTop <= top) n = +p.div.dataset.page;
        return n;
    }
    function goTo(n) {
        n = Math.min(Math.max(1, n), pdf.numPages);
        pagesBox.scrollTop = pages[n - 1].div.offsetTop - 10;
        pageInput.value = n;
    }
    function setScale(s) {
        const page = currentPage();
        scale = Math.min(4, Math.max(0.3, s));
        layout();
        goTo(page);
    }

    pagesBox.addEventListener('scroll', () => { pageInput.value = currentPage(); }, { passive: true });
    prev.onclick = () => goTo(currentPage() - 1);
    next.onclick = () => goTo(currentPage() + 1);
    pageInput.onchange = () => goTo(parseInt(pageInput.value, 10) || 1);
    zoomIn.onclick = () => (userZoomed = true) && setScale(ZOOM_STEPS.find(z => z > scale + 0.01) ?? scale * 1.25);
    zoomOut.onclick = () => (userZoomed = true) && setScale([...ZOOM_STEPS].reverse().find(z => z < scale - 0.01) ?? scale / 1.25);
    fit.onclick = () => { userZoomed = false; setScale(fitScale()); };
    full.onclick = () => (document.fullscreenElement ? document.exitFullscreen() : box.requestFullscreen?.());
    document.addEventListener('fullscreenchange', () => setTimeout(() => setScale(fitScale()), 100));
    pagesBox.addEventListener('keydown', e => {
        if (e.key === 'PageDown' || e.key === 'ArrowRight') { goTo(currentPage() + 1); e.preventDefault(); }
        if (e.key === 'PageUp' || e.key === 'ArrowLeft') { goTo(currentPage() - 1); e.preventDefault(); }
    });

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => { if (!userZoomed && Math.abs(scale - fitScale()) > 0.02) setScale(fitScale()); }, 250);
    });

    scale = fitScale();
    layout();
    box.dataset.ready = '1';
}

if (pdfjsLib) {
    document.querySelectorAll('.pdfjs[data-pdf]').forEach(mount);
}
