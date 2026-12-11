# DESIGN.md: SIM Alat CSSD (RS Kemenkes Surabaya)

> **Catatan sinkronisasi (branch `simrs`, Des 2026):** tampilan yang berjalan saat ini memakai gaya
> "modern soft glass" dengan warna & logo situs RS yang sudah ada (teal `#0e9f8d` / `#008765`); token-nya di
> `resources/css/app.css`, penjelasannya di `docs/CHANGELOG.md` Fase 6–10. Arah desain di bawah (latar foto
> gedung RS, aksen `#0A6C82`) berasal dari commit "Pembaruan UI" dan **belum diterapkan**, karena commit itu
> menata markup lama berbasis batch yang sudah diganti. Perlu diputuskan tim: tetap soft glass, atau
> latar foto RS diterapkan ulang di atas kode `simrs`.

## Design Read
Reading this as: internal hospital sterilization tracking web app for CSSD staff, clinical unit staff (IBS, IGD, ICU), and hospital administrators at RS Kemenkes Surabaya, using a unified RS Kemenkes Surabaya azure-teal visual identity from login through every authenticated screen, dial `ENERGY 2 / RHYTHM 2 / MOTION 2`.

## Direction (5 Lines)
- **Product:** Sistem pelacakan siklus sterilisasi alat medis berbasis QR untuk petugas CSSD, unit layanan, dan admin RS Kemenkes Surabaya.
- **Character:** Tenang, presisi klinis, serasi dengan identitas visual RS Kemenkes Surabaya.
- **World:** Kesatuan visual dari layar masuk gedung RS Kemenkes Surabaya hingga ruang kerja operasional harian dengan permukaan biru-es lembut dan label QR kontras tinggi.
- **Moments:** Strip alur 4 zona sterilisasi satu arah (Kotor -> Bersih -> Steril -> Unit), stasiun pemindaian QR 9 tahap, serta umpan balik interaksi tombol, kartu, dan skeleton shimmer saat memuat data.
- **Signature:** Latar belakang gelombang biru-teal RS Kemenkes Surabaya yang konsisten di seluruh aplikasi (tersembunyi otomatis saat cetak), permukaan kartu `#EDF5FC`, tombol biru-teal `#0A6C82`, dan logo resmi Kemenkes RS Surabaya.

## Dial & Motion
- `Dial: ENERGY 2 / RHYTHM 2 / MOTION 2`
- **Button Animation:** Angkatan mikro saat hover (`-translate-y-0.5`), feedback tekan (`active:scale-[0.97]`), dan kilau halus satu kali pada `.btn-primary` saat hover (`transform: translateX`).
- **Card Hover:** Elevasi bayangan & penguatan border halus pada `.card`, serta angkatan mikro (`-translate-y-0.5`) pada `.card-interactive` (tombol stasiun scan, pintasan dashboard, label QR, chip batch).
- **Skeleton Shimmer:** Animasi kilau GPU-composited (`@keyframes cssd-shimmer` dengan `transform: translateX`) melalui `.skeleton-shimmer` dan komponen `<x-table-skeleton />` pada seluruh tabel pencarian/filter/pagination, grid label QR, dan pergantian stasiun scan.
- **Aksesibilitas Gerak:** Seluruh animasi dan shimmer dinonaktifkan otomatis di bawah `@media (prefers-reduced-motion: reduce)`.

## Palet Warna (WCAG AA Terverifikasi)

### Latar & Permukaan (Selaras Background RS Kemenkes Surabaya)
- Fallback page background: `#00529C` dengan gambar penuh `public/images/app-bg-rs-kemenkes-surabaya.jpg` + lapisan tipis `from-[#003266]/34 via-[#004A8F]/16 to-[#003266]/28` (otomatis putih bersih saat cetak).
- Page header di atas latar biru: judul `#FFFFFF` + subjudul `#E4F2FE` (kontras > 7.5:1).
- Card, navbar, modal & footer surface: `#EDF5FC` (menghindari kontras putih keras sekaligus membuat logo `.jpg` menyatu tanpa kotak putih lewat `mix-blend-multiply`).
- Subtle surface (header tabel, panel sekunder): `#E1EEF8`
- Hairline border: `#C3DAEC`
- Control border (input, tombol sekunder, checkbox): `#83A8C4`
- Primary text: `#0B2239` (14.3:1 di atas `#EDF5FC`)
- Secondary text: `#26435E` (8.6:1 di atas `#EDF5FC`)
- Muted text: `#42607A` (5.5:1 di atas `#EDF5FC`)

### Aksen Merek (Ocean Teal-Blue RS Kemenkes Surabaya)
- Primary accent: `#0A6C82` (teks putih di atasnya 5.86:1, lulus WCAG AA)
- Primary accent hover: `#085668` (7.7:1)
- Primary accent active: `#064554`
- Accent surface tint: `#D5ECF4` dengan teks `#064857` (8.5:1)
- Livewire progress bar: `#00C2B8`

### Warna Semantik Zona
- **Zona Kotor / Menunggu:** `bg-amber-50 text-amber-900 ring-amber-300` (> 8.5:1)
- **Zona Bersih / Diproses:** `bg-sky-50 text-sky-900 ring-sky-300` (> 8.5:1)
- **Zona Steril & Siap:** `bg-teal-50 text-teal-900 ring-teal-300` dan `bg-emerald-50 text-emerald-900 ring-emerald-300` (> 8.0:1)
- **Kendala / Hilang / Override:** `bg-red-50 text-red-800 ring-red-300` (> 6.8:1)
- **Nonaktif / Dibatalkan / Barcode Diganti:** `bg-slate-100 text-slate-700 ring-slate-300` (> 8.2:1)

## Tipografi & Aset
- **Interface:** `Instrument Sans` (self-hosted via `Vite::fonts()`), bobot `400`, `500`, `600`; angka memakai `tabular-nums`.
- **Logo Resmi:** `public/images/logo-rs-kemenkes-surabaya.jpg` + favicon `public/favicon-kemenkes.svg`.
- **Background Login:** `public/images/login-bg-rs-kemenkes-surabaya.jpg`.
- **Background Aplikasi:** `public/images/app-bg-rs-kemenkes-surabaya.jpg`.
