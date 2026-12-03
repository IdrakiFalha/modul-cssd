# SIM Alat CSSD — RS Kemenkes Surabaya

Sistem Informasi Manajemen alat medis di CSSD (*Central Sterile Supply Department*).

## Status: Hari 1 — Fondasi, Auth, Role & Layout

Branch: `feat/setup-auth-layout`

- Laravel 13, Livewire 4, Tailwind CSS 4
- Database MariaDB / MySQL
- Enum `UserRole` (`admin`, `cssd_staff`, `nakes`) + middleware `EnsureUserHasRole`
- Migrasi `units` dan kolom CSSD pada `users`
- Login Livewire + rute terproteksi per peran
- Layout `app` / `guest`, navbar, dan komponen Blade bersama

## Teknologi

| Komponen | Versi |
|---|---|
| PHP | 8.3+ |
| Laravel | 13 |
| Livewire | 4 |
| Tailwind CSS | 4 |
| MariaDB / MySQL | 10.4+ / 8 |

## Instalasi

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`, lalu:

```bash
php artisan migrate
npm run build
php artisan serve
```

Buka <http://127.0.0.1:8000>.

Akun uji bisa dibuat lewat `php artisan tinker` sampai seeder demo ditambahkan di Hari 2.
