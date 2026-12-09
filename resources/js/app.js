// Mendaftarkan komponen Alpine untuk halaman Stasiun Scan (x-data="scanStation").
import scanStation from './scan-station';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('scanStation', scanStation);
});
