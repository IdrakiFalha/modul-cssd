# DESIGN.md: SIM Alat CSSD (RS Kemenkes Surabaya)

## Design Read
Reading this as: internal hospital sterilization tracking web app for CSSD staff, clinical unit staff (IBS, IGD, ICU), and hospital administrators at RS Kemenkes Surabaya, in a calm clinical-precision style, dial `ENERGY 1 / RHYTHM 2 / MOTION 1`.

## Direction (5 Lines)
- **Product:** Sistem pelacakan siklus sterilisasi alat medis berbasis QR untuk petugas CSSD, unit layanan, dan admin RS Kemenkes Surabaya.
- **Character:** Tenang, presisi klinis, tegas untuk audit.
- **World:** Ruang sterilisasi rumah sakit modern: kertas rekam steril, instrumen bedah baja, dan label QR kontras tinggi yang mudah dibaca sepanjang shift kerja.
- **Moments:** Strip alur 4 zona sterilisasi satu arah (Kotor -> Bersih -> Steril -> Unit) dan stasiun pemindaian QR berfokus tinggi dengan umpan balik langsung yang terbaca dari jarak lengan.
- **Signature:** Indikator progres 4 zona CSSD yang konsisten pada dashboard operasional, stasiun scan, dan halaman jejak batch, dipadukan dengan kode batch/order ber-font mono tabular dan logo resmi Kemenkes RS Surabaya.

## Dial Antislop
- `Dial: ENERGY 1 / RHYTHM 2 / MOTION 1`
- **ENERGY 1 (Tenang):** Permukaan netral, tanpa gradient warna-warni, tanpa glow, fokus pada keterbacaan data klinis.
- **RHYTHM 2 (Konsisten dengan variasi hierarki):** Komposisi tiap halaman mengikuti keputusan utama perannya (antrean pendataan dan stasiun scan di CSSD, pengambilan alat siap terima di Unit, ringkasan zona dan pencarian audit di Admin).
- **MOTION 1 (Transisi feedback saja):** Hanya transisi warna/border cepat (`150ms cubic-bezier(0.22, 1, 0.36, 1)`) tanpa animasi looping atau elemen melayang, dan tunduk penuh pada `prefers-reduced-motion: reduce`.

## Palet Warna (WCAG AA Terverifikasi)

### Permukaan & Tinta Netral (Tint Klinis Halus)
- Page background: `#F6F8F8`
- Card surface: `#FFFFFF`
- Subtle surface (header tabel, baris sorot): `#F1F5F4`
- Hairline border (kartu, pembatas): `#DDE4E3`
- Control border (input, tombol sekunder, checkbox): `#859493` (kontras >= 3.1:1 di atas putih, memenuhi WCAG 1.4.11)
- Primary text: `#0F1F21` (16.5:1 di atas putih)
- Secondary text: `#3B4F52` (8.4:1 di atas putih)
- Muted text: `#536568` (6.1:1 di atas putih, 5.7:1 di atas `#F6F8F8`)

### Aksen Merek (Selaras dengan Logo Kemenkes RS Surabaya)
- Primary accent: `#0F6A63` (teks putih di atasnya 6.44:1, lulus WCAG AA)
- Primary accent hover: `#0B5550` (8.3:1)
- Primary accent active: `#094440`
- Accent surface tint: `#E8F4F2` dengan teks `#0A4D48` (8.8:1)

### Warna Semantik Zona (Maksimal 3 Zona + 1 Merah Kendala + Netral)
- **Zona Kotor / Menunggu:** `bg-amber-50 text-amber-900 ring-amber-300` (> 8.5:1)
- **Zona Bersih / Diproses:** `bg-sky-50 text-sky-900 ring-sky-300` (> 8.5:1)
- **Zona Steril & Siap:** `bg-teal-50 text-teal-900 ring-teal-300` dan `bg-emerald-50 text-emerald-900 ring-emerald-300` (> 8.0:1)
- **Kendala / Hilang / Override:** `bg-red-50 text-red-800 ring-red-300` (> 6.8:1)
- **Nonaktif / Dibatalkan / Barcode Diganti:** `bg-slate-100 text-slate-700 ring-slate-300` (> 8.2:1)

## Tipografi
- **Interface:** `Instrument Sans` (self-hosted lewat `laravel-vite-plugin/fonts` dan `Vite::fonts()`), bobot `400`, `500`, `600`. Dipilih karena proporsi geometris-humanisnya jernih untuk tabel operasional dan label klinis di desktop maupun HP.
- **Monospace:** System monospace (`ui-monospace`, `Cascadia Mono`, `Consolas`) untuk kode QR/batch (`CSSD-...`), nomor order (`DO-...`), dan stempel waktu.
- **Aturan:** Sentence case untuk label dan header tabel (tanpa uppercase tracking lebar); semua angka KPI, jumlah, dan jam memakai `tabular-nums`.

## Spasi, Radius & Elevasi
- **Skala spasi:** Kelipatan 4px (`8`, `12`, `16`, `20`, `24`). Target sentuh tombol/kontrol minimal `44px` (`min-h-11`) untuk kenyamanan petugas di layar sentuh HP.
- **Skala radius (nested):** Badge/tag `6px` (`rounded-md`), kontrol/tombol/input `8px` (`rounded-lg`), kartu `12px` (`rounded-xl`), modal `16px` (`rounded-2xl`).
- **Elevasi:** Kartu dan navbar duduk datar dengan hairline border (`border-[#DDE4E3]`); shadow hanya dipakai pada elemen melayang (modal/dialog).

## Aset Logo Resmi
- Logo utama: `public/images/logo-rs-kemenkes-surabaya.jpg` (latar putih bersih dengan `mix-blend-multiply`) ditampilkan melalui `<x-brand-logo />` di navbar seluruh halaman, halaman login, header cetak label QR, dan footer aplikasi.
- Favicon tab browser: `public/favicon-kemenkes.svg`.
