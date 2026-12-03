import './bootstrap';

// Alpine.js is already included with Livewire 3
// No need to import and start Alpine manually

// Menu aksi tabel admin (<x-menu-aksi>): popover diletakkan di bawah tombolnya,
// rata kanan, dan naik ke atas tombol bila tidak muat di bawah.
const pemicuMenu = (menu) => document.querySelector(`[popovertarget="${menu.id}"]`);

function letakkanMenu(menu) {
    const tombol = pemicuMenu(menu);
    if (!tombol) return;

    const r = tombol.getBoundingClientRect();
    const lebar = menu.offsetWidth;
    const tinggi = menu.offsetHeight;
    const kiri = Math.min(Math.max(8, r.right - lebar), window.innerWidth - lebar - 8);
    const atas = r.bottom + 4 + tinggi <= window.innerHeight - 8 ? r.bottom + 4 : Math.max(8, r.top - tinggi - 4);

    menu.style.left = `${kiri}px`;
    menu.style.top = `${atas}px`;
}

const butirMenu = (menu) => [...menu.querySelectorAll('a[href], button:not([disabled])')];

document.addEventListener('toggle', (e) => {
    const menu = e.target;
    if (!(menu instanceof HTMLElement) || !menu.matches('[data-menu-aksi]')) return;

    pemicuMenu(menu)?.setAttribute('aria-expanded', e.newState === 'open' ? 'true' : 'false');

    if (e.newState === 'open') {
        letakkanMenu(menu);
        butirMenu(menu)[0]?.focus();
    }
}, true);

// Panah atas/bawah berpindah antarpilihan di menu yang terbuka.
document.addEventListener('keydown', (e) => {
    const menu = e.target instanceof Element ? e.target.closest('[data-menu-aksi]') : null;
    if (!menu || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(e.key)) return;

    const butir = butirMenu(menu);
    const i = butir.indexOf(document.activeElement);
    const tujuan = { ArrowDown: i + 1, ArrowUp: i - 1, Home: 0, End: butir.length - 1 }[e.key];

    e.preventDefault();
    butir[(tujuan + butir.length) % butir.length]?.focus();
});

// Menu menempel ke posisi tombol saat dibuka; tutup bila halaman/tabel digulir atau layar berubah ukuran.
const tutupSemuaMenu = (e) => {
    if (e?.target instanceof Element && e.target.closest('[data-menu-aksi]')) return;
    document.querySelectorAll('[data-menu-aksi]:popover-open').forEach((m) => m.hidePopover());
};
window.addEventListener('scroll', tutupSemuaMenu, true);
window.addEventListener('resize', tutupSemuaMenu);
