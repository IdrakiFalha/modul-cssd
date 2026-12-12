/*
 * Tur interaktif per halaman — tanpa library/CDN supaya jalan offline.
 *
 * Langkah dibaca dari <script type="application/json" data-page-tour> yang
 * dirender components/page-guide.blade.php (sumber: resources/guides/tur-halaman.php).
 * Tiap langkah: { target, title, body, closest? }.
 *   target  "text:Label" → tombol/tautan/judul/label yang teksnya diawali "Label".
 *           selain itu    → selektor CSS.
 * Langkah yang elemennya tidak ada atau tersembunyi dilewati otomatis.
 *
 * Selama tur: layar diredupkan kecuali elemen yang disorot, kartu penjelasan
 * role="dialog" menerima fokus, ←/→/Esc untuk navigasi, dan shortcut keyboard
 * halaman (mis. input scan yang menangkap Enter) tidak ikut terpicu.
 */

const GAP = 12; // jarak kartu ke elemen & ke tepi layar (px)
const TEXT_TARGETS = 'main button, main a, main h2, main h3, main label, main .field-label, main summary, main [role="tab"], nav a';

let state = null;

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function isVisible(el) {
    if (!el || !el.isConnected) return false;
    if (el.closest('[hidden], [aria-hidden="true"]')) return false;
    const r = el.getBoundingClientRect();
    if (r.width === 0 && r.height === 0) return false;
    const cs = getComputedStyle(el);
    return cs.visibility !== 'hidden' && cs.display !== 'none';
}

function findTarget(step) {
    let candidates = [];
    if (step.target.startsWith('text:')) {
        const label = step.target.slice(5).trim().toLowerCase();
        candidates = [...document.querySelectorAll(TEXT_TARGETS)].filter((el) =>
            el.textContent.replace(/\s+/g, ' ').trim().toLowerCase().startsWith(label),
        );
    } else {
        try {
            candidates = [...document.querySelectorAll(step.target)];
        } catch {
            candidates = []; // selektor tidak valid → langkah dilewati
        }
    }
    const el = candidates.find(isVisible);
    if (!el) return null;
    const wrap = step.closest ? el.closest(step.closest) : null;
    return wrap && isVisible(wrap) ? wrap : el;
}

function build() {
    const root = document.createElement('div');
    root.className = 'tour-root';
    root.innerHTML = `
        <div class="tour-spotlight" aria-hidden="true"></div>
        <div class="tour-card" role="dialog" aria-modal="true" aria-labelledby="tour-title" aria-describedby="tour-body" tabindex="-1">
            <div class="tour-head">
                <span class="tour-count" aria-live="polite"></span>
                <button type="button" class="tour-close" data-act="close" aria-label="Tutup tur">✕</button>
            </div>
            <h2 id="tour-title" class="tour-title"></h2>
            <p id="tour-body" class="tour-body"></p>
            <div class="tour-actions">
                <button type="button" class="btn-secondary" data-act="prev">Kembali</button>
                <button type="button" class="btn-primary" data-act="next">Lanjut</button>
            </div>
        </div>`;
    root.addEventListener('click', (e) => {
        const act = e.target.closest('[data-act]')?.dataset.act;
        if (act === 'close') stop();
        if (act === 'prev') go(-1);
        if (act === 'next') go(+1);
    });
    document.body.appendChild(root);
    return root;
}

/** Cari langkah terlihat berikutnya dari posisi `from` ke arah `dir`. */
function seek(from, dir) {
    for (let i = from; i >= 0 && i < state.steps.length; i += dir) {
        const el = findTarget(state.steps[i]);
        if (el) return { i, el };
    }
    return null;
}

function visibleCount() {
    return state.steps.filter((s) => findTarget(s)).length;
}

function go(dir) {
    const found = seek(state.index + dir, dir);
    if (!found) {
        if (dir > 0) stop();
        return;
    }
    show(found.i, found.el);
}

function show(i, el) {
    state.index = i;
    state.el = el;
    const step = state.steps[i];
    const root = state.root;

    // Nomor urut dihitung dari langkah yang benar-benar terlihat di halaman ini.
    const visible = state.steps.map((s, k) => (findTarget(s) ? k : -1)).filter((k) => k >= 0);
    const pos = visible.indexOf(i) + 1;
    root.querySelector('.tour-count').textContent = `${pos} / ${visible.length}`;
    root.querySelector('.tour-title').textContent = step.title;
    root.querySelector('.tour-body').textContent = step.body;
    root.querySelector('[data-act="prev"]').disabled = pos <= 1;
    root.querySelector('[data-act="next"]').textContent = pos >= visible.length ? 'Selesai' : 'Lanjut';

    el.scrollIntoView({ block: 'center', inline: 'nearest', behavior: reducedMotion() ? 'auto' : 'smooth' });
    // Tunggu scroll selesai sebelum mengukur posisi.
    clearTimeout(state.timer);
    state.timer = setTimeout(place, reducedMotion() ? 0 : 350);
    place();
    root.querySelector('.tour-card').focus({ preventScroll: true });
}

function place() {
    if (!state?.el) return;
    const r = state.el.getBoundingClientRect();
    const spot = state.root.querySelector('.tour-spotlight');
    const pad = 6;
    spot.style.setProperty('--x', `${r.left - pad}px`);
    spot.style.setProperty('--y', `${r.top - pad}px`);
    spot.style.setProperty('--w', `${r.width + pad * 2}px`);
    spot.style.setProperty('--h', `${r.height + pad * 2}px`);

    const card = state.root.querySelector('.tour-card');
    const cw = card.offsetWidth;
    const ch = card.offsetHeight;
    const vw = window.innerWidth;
    const vh = window.innerHeight;

    // Kartu di bawah elemen bila muat, kalau tidak di atas; selalu di-clamp ke layar.
    let top = r.bottom + GAP;
    if (top + ch > vh - GAP) top = r.top - ch - GAP;
    if (top < GAP) top = Math.min(vh - ch - GAP, Math.max(GAP, r.bottom + GAP));
    let left = r.left + r.width / 2 - cw / 2;
    left = Math.max(GAP, Math.min(left, vw - cw - GAP));
    card.style.setProperty('--x', `${left}px`);
    card.style.setProperty('--y', `${Math.max(GAP, top)}px`);
}

/** Tahan semua tombol keyboard selama tur supaya shortcut halaman tidak terpicu. */
function onKeyDown(e) {
    if (!state) return;
    const card = state.root.querySelector('.tour-card');
    const onCardButton = card.contains(e.target) && e.target.tagName === 'BUTTON' && (e.key === 'Enter' || e.key === ' ');

    if (e.key === 'Escape') stop();
    else if (e.key === 'ArrowRight') go(+1);
    else if (e.key === 'ArrowLeft') go(-1);
    else if (e.key === 'Tab') {
        // Jebak fokus di dalam kartu.
        const items = [...card.querySelectorAll('button:not([disabled])')];
        const idx = items.indexOf(document.activeElement);
        const nextIdx = e.shiftKey ? (idx <= 0 ? items.length - 1 : idx - 1) : (idx + 1) % items.length;
        items[nextIdx]?.focus();
    }

    // Enter/Spasi di tombol kartu tetap menjalankan klik bawaannya; selain itu
    // aksi bawaan dibatalkan. Event tidak diteruskan ke listener halaman mana pun.
    if (!onCardButton) e.preventDefault();
    e.stopImmediatePropagation();
}

function onKeyUp(e) {
    if (state) e.stopImmediatePropagation();
}

function onViewport() {
    if (state) place();
}

export function start(steps, opener) {
    if (state) stop();
    if (!steps?.length) return;
    state = { steps, index: -1, el: null, root: build(), opener, timer: null };
    window.addEventListener('keydown', onKeyDown, true);
    window.addEventListener('keyup', onKeyUp, true);
    window.addEventListener('resize', onViewport);
    window.addEventListener('scroll', onViewport, true);
    if (visibleCount() === 0) {
        stop();
        return;
    }
    go(+1);
}

export function stop() {
    if (!state) return;
    clearTimeout(state.timer);
    window.removeEventListener('keydown', onKeyDown, true);
    window.removeEventListener('keyup', onKeyUp, true);
    window.removeEventListener('resize', onViewport);
    window.removeEventListener('scroll', onViewport, true);
    state.root.remove();
    const opener = state.opener;
    state = null;
    opener?.focus({ preventScroll: true });
}

// Tombol "▶ Tur interaktif" (delegasi event: tetap jalan setelah wire:navigate).
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-tour-start]');
    if (!btn) return;
    e.preventDefault();
    const data = btn.closest('.page-guide')?.querySelector('script[data-page-tour]');
    if (!data) return;
    try {
        start(JSON.parse(data.textContent), btn);
    } catch {
        /* data tur rusak → abaikan */
    }
});

// Pindah halaman lewat wire:navigate → tutup tur yang masih terbuka.
document.addEventListener('livewire:navigating', stop);
