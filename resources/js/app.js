// Bundel frontend: Tailwind + Vite. Scanner QR (Hari 5) didaftarkan sebagai komponen Alpine
// milik Livewire; pakai di Blade dengan x-data="scanStation".
import scanStation from './scan-station';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('scanStation', scanStation);
});
