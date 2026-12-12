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

---

## Fase 8 — Hero dashboard, kartu statistik, kontras, login

**Tujuan:** halaman utama tiap peran punya pembuka yang jelas, dan semua teks lolos kontras WCAG AA.

**Yang berubah**

- `x-page-header` dapat varian `hero`: kartu `rounded-2xl bg-hero shadow-lift` dengan 2 blob blur dekoratif.
  Dipakai di Dashboard Admin, CSSD, Unit, dan halaman Panduan. Di atas hero, tombol utama dibalik jadi putih
  supaya menonjol.
- **Kartu statistik menimpa bawah hero** bila grid bertanda `hero-stats` tepat di bawah hero
  (selektor CSS `:has()`). Kartunya putih 95% + blur + `shadow-lift`.
  - Bila ada banner (mis. CITO, alat siap diterima) di antaranya, susunan tetap normal. **Urutan konten tidak diubah.**
  - Di HP (<640px) efek timpa dimatikan, karena tombol hero turun baris dan akan tertutup.
- **Kontras:** teks `slate-400` (±2,6:1) diganti `slate-500` (±4,7:1) di seluruh view (63 tempat).
  Placeholder input `slate-500`. Subjudul header `slate-600`.
- `.field-input` kini menetapkan warna teksnya sendiri. Sebelumnya input di dalam hero mewarisi teks putih
  dan isinya tidak terbaca.
- **`.grid > * { min-width: 0 }`**: kartu berisi tabel lebar tidak lagi melebarkan halaman di HP. Sebelumnya
  Dashboard Unit bisa digeser horizontal sampai 590px di layar 390px.
- **TomSelect** (dropdown yang bisa diketik): bingkai dobel dihapus, lengkung/fokus mengikuti token.
- **Login:** kartu kaca `rounded-2xl`, input & tombol memakai class bersama (`field-input`, `btn-primary`).

**Dicek di** 390/768/1280px: Dashboard Admin/CSSD/Unit, Order Masuk, Distribusi, Siklus Mesin, Order Saya,
Penerimaan, Telusur Alat, Panduan, Login. Tidak ada scroll horizontal. Test login & halaman lulus.

## Fase 9 — Panel panduan per halaman

**Tujuan:** pengguna baru paham fungsi halaman dan urutan kerjanya tanpa membuka menu Panduan Penggunaan.

**Yang berubah**

- Panel **"Panduan: <nama halaman>"** tampil di bawah judul setiap halaman yang punya entri (25 halaman:
  admin, CSSD, unit, detail paket, notifikasi). Isinya:
  - **Halaman ini untuk apa**: satu paragraf.
  - **Langkah**: bernomor, dengan nama tombol **persis** seperti di layar (dicek dengan grep ke view).
  - **Perlu diketahui**: tips dan peringatan.
  - Tautan **Berikutnya: …** ke halaman lanjutan dalam alur.
- Desktop 2 kolom, HP 1 kolom. Di dashboard, panel ada **di dalam hero**, supaya kartu statistik tetap bisa
  menimpa bawah hero.
- **Terbuka saat kunjungan pertama**, lalu buka/tutup diingat per halaman di `localStorage`
  (kunci `cssd-panduan:<route>`, dibungkus try/catch bila storage diblokir).
- Panel diberi `wire:ignore`: halaman yang memakai `wire:poll` tidak menutup kembali panel yang sedang dibuka.
- Teks panduan boleh memakai `**tebal**`. Selain itu semua teks di-escape (`PageGuides::format`).

**Data terpisah dari logika**

| File | Isi |
|---|---|
| `resources/guides/panduan-halaman.php` | Teks panel per nama route. Edit teks cukup di sini |
| `app/Support/PageGuides.php` | Pembaca data + format tebal |
| `resources/views/components/page-guide.blade.php` | Tampilan panel (dipanggil otomatis oleh `x-page-header`) |

**Test:** `PageGuidePanelTest` memastikan setiap kunci data adalah route yang ada, tautan "Berikutnya" valid,
halaman utama tiap peran menampilkan panelnya, dan HTML di teks tetap di-escape.

**Dicek di** 390/768/1280px: Dashboard CSSD/Unit/Admin, Order Masuk, Stasiun Scan, Siklus Mesin, Buat Order,
Pendataan Alat, Telusur Alat. Tidak ada scroll horizontal.

## Fase 10 — Tur interaktif per halaman

**Tujuan:** menunjukkan langsung **di mana** tombol dan bagian penting berada, bukan hanya menjelaskannya.

**Cara pakai:** klik **▶ Tur interaktif** di judul panel panduan. Di HP tombolnya bertuliskan "Tur".

**Perilaku**

- Layar diredupkan, kecuali elemen yang sedang dijelaskan (spotlight). Kartu penjelasan menampilkan nomor
  ("3 / 8"), judul, isi, dan tombol **Kembali**, **Lanjut** (di langkah terakhir: **Selesai**), dan **✕**.
- Keyboard: **→** lanjut, **←** kembali, **Esc** tutup. Tab berputar di dalam kartu saja.
- Kartu `role="dialog"` menerima fokus. Setelah tur ditutup, fokus kembali ke tombol tur.
- Halaman di-scroll otomatis ke elemen. Kartu ditaruh di bawah elemen bila muat, kalau tidak di atasnya,
  dan selalu dijepit di dalam layar (dicek di 390 dan 1280px).
- **Langkah yang elemennya tidak ada atau tersembunyi dilewati otomatis**, dan nomor urut menyesuaikan.
  Contoh: langkah "Siklus mesin" di Stasiun Scan hanya muncul saat tahap Sterilisasi dipilih, dan banner
  CITO hanya dijelaskan bila memang ada order CITO.
- Selama tur, **shortcut keyboard halaman tidak terpicu**. Contoh: Enter tidak mengirim kode di input scan.
- Animasi hanya `transform`/`opacity` dengan easing token. Mati bila pengguna memilih *reduce motion*.
- Tur ditutup otomatis saat pindah halaman (`wire:navigate`).
- Tanpa library atau CDN, jadi tetap jalan di jaringan RS tanpa internet.

**Data terpisah dari logika**

| File | Isi |
|---|---|
| `resources/guides/tur-halaman.php` | Langkah tur per route: `target` (selektor CSS atau `text:<label di layar>`), `closest` (opsional, pembungkus yang disorot), `title`, `body` |
| `resources/js/page-tour.js` | Mesin tur (vanilla JS), di-import dari `app.js` |
| `resources/css/app.css` | Gaya `.tour-*` di akhir file, memakai token yang sudah ada |

Penanda `data-tour="header-actions"` (tombol di header halaman) dan `data-tour="scan-input"` (komponen scan)
ditambahkan supaya target tur tidak bergantung pada susunan class.

**Dicek:** setiap halaman diaudit di browser untuk mencari langkah yang elemennya tidak ketemu. Yang tersisa
hanya yang memang bergantung data atau peran. Contoh: daftar mesin khusus admin, dan tombol Serahkan baru
muncul setelah unit dipilih. Full test suite: **77/77 lulus**.

## Fase 11 — Rekap bulanan CSSD

**Tujuan:** laporan kerja CSSD per bulan untuk laporan instalasi dan akreditasi, tanpa input tambahan dari petugas.

**Halaman:** menu **Laporan → Rekap Bulanan** (`/cssd/rekap`, untuk Admin dan Petugas CSSD; unit ditolak 403).

**Isi rekap (bulan dipilih lewat kotak Bulan / Sebelumnya / Berikutnya, `?bulan=YYYY-MM`)**

- Ringkasan: order masuk (CITO, dibatalkan), paket didata, paket lolos steril, paket diserahkan (jumlah serah terima & yang dikonfirmasi).
- Waktu proses: rata-rata dan median dari paket didata sampai lolos steril masuk gudang, serta rata-rata waktu konfirmasi terima unit.
- Kejadian yang perlu ditinjau: recall siklus gagal, kedaluwarsa, hilang, tidak dipakai lagi. Angka > 0 diberi tulisan "Perlu tinjau" (tidak hanya warna).
- Siklus mesin per metode: jumlah siklus, lolos, gagal, paket.
- Per unit: order, CITO, paket didata, paket diserahkan, hilang (menurut unit pemilik paket).

**Ekspor:** **Unduh Excel (CSV)** dipisah titik koma + BOM UTF-8 supaya langsung rapi di Excel berbahasa Indonesia; **Cetak / Simpan PDF** lewat jendela cetak browser (menu, panel panduan, dan tombol disembunyikan saat cetak).

**Cara hitung:** semua angka dihitung dari jejak audit yang sudah ada (`package_events`, `sterilization_cycles`, `pickups`, `delivery_orders`) di `app/Services/MonthlyReportService.php`. Tidak ada tabel baru, jadi bulan lama selalu bisa dibuka ulang dengan hasil yang sama. Bulan masa depan / format salah otomatis jatuh ke bulan berjalan.

**Catatan data demo:** data demo dibuat serentak saat seed, jadi waktu proses di demo tampil 0 jam. Di data nyata angkanya terisi.

**Test:** `MonthlyReportTest` (5 test): angka hanya menghitung kejadian di bulan terpilih (dengan pengecoh di bulan sebelah), bulan kosong tanpa error, hak akses, validasi bulan, isi ekspor CSV.

## Fase 12 — Dokumen UAT

**Tujuan:** panduan uji terima oleh pengguna asli (petugas CSSD, perawat unit/IBS, admin) sebelum dipakai sungguhan.

- `docs/UAT.md` berisi 40 skenario: Unit/IBS (13), Petugas CSSD (15), Admin (8), Umum (4).
- Tiap skenario: langkah dengan nama tombol persis, hasil yang diharapkan, test otomatis yang sudah
  memeriksa logikanya, serta kolom Hasil (L/G) dan Catatan untuk diisi penguji.
- Bagian E memuat pertanyaan terbuka dari `docs/ALUR_SISTEM.md` bagian 10, ditambah pertanyaan soal isi rekap bulanan.
- Kriteria diterima: semua skenario keselamatan pasien lulus; yang gagal dicatat sebagai GitHub Issue berlabel `uat`.

UAT belum dijalankan. Dokumen ini disiapkan untuk diisi tim QA bersama petugas CSSD dan unit.

## Merge `main` → `simrs` (Des 2026)

Setelah `simrs` dibuat, `main` mendapat 3 commit baru dari tim (6b93fb5, d0f7c8b, 49cf299 "Pembaruan UI").
Commit itu digabung lewat **merge biasa**, tanpa rewrite, jadi riwayat tim tetap utuh.

**Yang diambil dari `main`**

- `ALUR_SISTEM.md` (root), perubahan `README.md`, `DESIGN.md`, gambar `public/images/*-bg-rs-kemenkes-surabaya.jpg`,
  komponen `table-skeleton` dan `dynamic-bg-waves` (file ada, belum dipakai di halaman).
- Tampilan pagination berbahasa Indonesia (`resources/views/vendor/livewire/tailwind.blade.php`). Class-nya
  dipetakan ke palet `simrs` karena token aslinya (`ink-*`, `surface-*`, `brand`) ada di `app.css` versi
  "Pembaruan UI" yang tidak ikut. Tanpa pemetaan ini, tombol halaman tampil tanpa gaya.
- Ide **jumlah paket menunggu per stasiun**: di `simrs` tampil di dropdown Stasiun Scan
  ("Pencucian — 5 menunggu"), dihitung dengan satu query per render.

**Yang tidak diambil, dan alasannya**

- Perubahan tampilan per halaman dari "Pembaruan UI" (30 file view + `app.css`): semuanya menata markup versi
  batch (`ItemBatch`, `batch-show`, `brand-logo`, `cssd-flow-strip`) yang sudah diganti di Fase 1–12. Untuk
  file yang bentrok dipakai versi `simrs`.
- Arah desain baru di `DESIGN.md` (latar foto gedung RS, aksen `#0A6C82`) belum diterapkan. Di atas
  `DESIGN.md` dan `ALUR_SISTEM.md` ditambahkan catatan sinkronisasi. **Perlu keputusan tim**: tetap soft glass,
  atau latar foto RS diterapkan ulang di atas kode `simrs`.

## Fase 13 — Gabung ide "Pembaruan UI": foto gedung RS di login & gelombang animasi

**Tujuan:** memakai ide visual dari commit "Pembaruan UI" (Idraki) tanpa mengubah warna dan logo yang sudah dipilih.

- **Halaman login**: latar foto gedung RS Kemenkes Surabaya (`public/images/login-bg-rs-kemenkes-surabaya.jpg`)
  dengan lapisan teal gelap. Di desktop kartu login ditaruh di kiri, jadi gedung dan logo RS terlihat di kanan;
  di HP kartu di tengah. Logo, judul, dan keterangan dipindah ke **dalam** kartu supaya kontras teks tidak
  bergantung pada bagian foto di belakangnya.
- **Gelombang animasi** (`components/dynamic-bg-waves`): garis sutra, partikel cahaya, dan dua lapis ombak
  dengan garis emas aksen logo. Warnanya dipetakan ke teal/sky/amber dari palet (tanpa hex baru). Dipakai di
  login (tipis), hero dashboard, dan hero Panduan (versi `compact`, supaya kartu statistik yang menimpa hero
  tetap rapi).
- Animasi hanya `transform`/`opacity`, mati saat *reduce motion*, disembunyikan saat cetak, dan tidak bisa diklik.
- `DESIGN.md`: catatan sinkronisasi diperbarui.

## Perbaikan — Panel panduan & tombol tur hilang setelah auto-refresh

**Masalah:** di halaman yang memakai `wire:poll` (Dashboard Unit tiap 15 detik, Dashboard Admin/CSSD, dst.),
panel "Panduan: …" dan tombol **Tur interaktif** hilang setelah refresh otomatis pertama. Ditemukan saat
merekam video demo.

**Penyebab:** komponen `page-guide` mencari teks panduan berdasarkan `request()->route()`. Saat Livewire
me-render ulang (poll atau aksi), request yang berjalan adalah endpoint update Livewire, bukan halaman aslinya,
sehingga panduan tidak ditemukan dan panel dirender kosong.

**Perbaikan:**
- `app/Support/PageGuides.php`: fungsi baru `currentRoute()` — pada request Livewire, route dicocokkan ulang
  dari URL asli halaman (`Livewire::originalPath()`); request biasa tetap memakai route aktif.
- `resources/views/components/page-guide.blade.php`: memakai `PageGuides::currentRoute()`.
- `tests/Feature/PageGuidePanelTest.php`: test regresi yang mengirim request update Livewire sungguhan
  (seperti `wire:poll`) lalu memastikan panel & tombol tur masih ada. Test ini gagal tanpa perbaikan.

Hasil: 83/83 test lulus.
