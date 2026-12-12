import QrScanner from 'qr-scanner';
// Tur interaktif per halaman (tombol "▶ Tur interaktif" di panel panduan).
import './page-tour';

// Dipakai oleh komponen Alpine "scanStation" di halaman stasiun scan.
// Diekspos lewat window karena skrip komponen Livewire (@script) berjalan
// di luar bundel modul Vite sehingga tidak bisa meng-import langsung.
window.QrScanner = QrScanner;
