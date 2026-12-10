# Catatan Perubahan — SIM Alat CSSD

Setiap fase = satu commit di branch `simrs`. Bagian ini menjelaskan **apa yang berubah, kenapa, dan file mana
yang disentuh**, supaya anggota tim bisa me-review tanpa membaca seluruh diff.

---

## Fase 1–5 — Sinkronisasi dengan versi terbaru (repo Interaksi_Pasien)

| Fase | Commit | Isi |
|---|---|---|
| 1 | Samakan basis kode dengan versi upweb | Tampilan sidebar + teal situs RS, panduan, pendataan alat di unit, scan terima, lokasi pengambilan |
| 2 | Perbaiki alur CSSD sesuai praktik nyata | Istilah batch → **paket** (migrasi rename, data lama aman), cara serah (dijemput/diantar, IBS selalu dijemput), siklus mesin sterilisasi + recall, ED dari tanggal masuk mesin. Test lama berbasis `ItemBatch` diganti test baru |
| 3 | Deklarasi order cukup nama alat + jumlah | Stok unit dikurangi otomatis (FEFO), skrip `start-demo.bat` / `reset-demo-data.bat` |
| 4 | Tutup celah keamanan pasien | Cek steril menunggu siklus selesai, indikator biologi belakangan, paket kedaluwarsa tidak bisa diantar/dipakai |
| 5 | Glosarium & panduan per peran | `app/Support/Glossary.php`, halaman `/panduan` |

Detail alur ada di [`docs/ALUR_SISTEM.md`](ALUR_SISTEM.md).

---

## Fase 6 — Restyle "modern soft glass": token & dasar

**Tujuan:** menyiapkan semua token gaya baru di satu file, tanpa mengubah palet warna, isi, atau logika.

**Pemetaan peran warna → token yang sudah ada** (tidak ada hex baru):

| Peran | Token | Catatan |
|---|---|---|
| Brand | `teal-600` `#0e9f8d` | warna situs RS, tidak berubah |
| Brand gelap | `teal-700` `#008765` → `teal-900` | hero, bayangan, tombol utama |
| Brand muda | `teal-200` | glow latar kiri atas |
| Aksen-2 | `sky` | sudah dipakai untuk kotak info |
| Aksen-3 | `emerald` | sudah dipakai untuk status sukses |
| Permukaan hangat | `amber-50` | glow latar kiri bawah |
| Teks gelap | `slate-900` | |

**Yang berubah**

- `resources/css/app.css` — satu-satunya file berisi nilai px/warna mentah:
  - radius `sm 8 · md 12 · lg 16 · xl 24 · 2xl 32 · full`;
  - bayangan `shadow-card` dan `shadow-lift` (warna teks gelap + brand gelap, alpha kecil);
  - utility `bg-ambient`, `glass`, `glass-solid`, `bg-hero`, `bg-section`;
  - skala tipografi `hero 40/48` … `caption 12/16`;
  - animasi `rise-in` (hanya transform + opacity, `cubic-bezier(0.16, 1, 0.3, 1)`), mati saat `prefers-reduced-motion: reduce`;
  - perbaikan `[hidden] { display: none !important }` (class `.grid` mengalahkan atribut `hidden`).
- `.card`: lengkung 24px, bayangan brand halus, muncul dengan rise-in. Animasi memakai `fill-mode: backwards`, supaya setelah selesai tidak ada `transform` tersisa yang merusak posisi modal `position: fixed` di dalam kartu.
- Tombol `.btn-*` tinggi 48px, lengkung 8px.
- **Tombol utama memakai `teal-700`, bukan `teal-600`.** Teks putih di atas `teal-600` hanya ±3,2:1 (gagal WCAG AA), sedangkan di atas `teal-700` ±4,5:1.
- Font: heading **Plus Jakarta Sans**, body **Inter**. Keduanya di-hosting sendiri lewat plugin font Vite (`vite.config.js`), menggantikan link Google Fonts. Aplikasi tetap jalan tanpa internet.
- `layouts/app` & `layouts/guest`: latar `bg-ambient`.

**Kontras `bg-hero`** (dihitung untuk teks putih): latar `teal-900` → `teal-700`. Glow `emerald-700` α0,45 di titik terkuat ±4,9:1, glow `sky-700` α0,55 ±7,3:1. Shade 200/300 tidak dipakai karena akan menurunkan kontras di bawah 4,5:1.

---

## Fase 7 — Sidebar kaca mengambang, layout, footer

**Tujuan:** kerangka halaman mengikuti gaya kaca. Isi menu, urutan, dan hak akses per peran tidak berubah
(array `$nav` di `partials/navbar.blade.php` tetap sama).

**Yang berubah**

- **Desktop (≥768px):** sidebar menjadi panel kaca mengambang (`sticky top-3`, tinggi layar − 24px,
  `rounded-2xl`, `glass`, `shadow-card`). Item menu tinggi 44px, `rounded-xl`.
  - Item aktif: latar `teal-50`, teks `teal-800`, huruf tebal, garis di kiri, dan `aria-current="page"`.
    Aktif tidak dibedakan dengan warna saja.
  - Judul grup menu `slate-500`. `slate-400` sebelumnya hanya ±2,6:1 di atas putih.
- **HP (<768px):** sidebar geser + tombol ☰ diganti **kartu kaca di atas** berisi logo, notifikasi, Keluar,
  dan menu yang digeser horizontal. Item aktif otomatis digeser ke tengah.
- **Konten** dibatasi lebar maksimum 1200px dan selalu di tengah, dengan jarak samping 12px di HP.
- **Footer** kaca `rounded-2xl` di dalam lebar konten (logo + nama sistem).
- `x-page-header`: tombol aksi boleh turun baris. Sebelumnya bertumpuk di layar 390–768px.
- Utility baru di file token: `h-shell`.

**Dicek di** 390px, 768px, dan 1280px (Dashboard CSSD, Buat Order, Pendataan Alat di Unit): tidak ada scroll
horizontal. Test halaman (`RouteSmokeTest`, `PageRenderTest`, `SeededSmokeTest`, `RoleAccessTest`) lulus.
