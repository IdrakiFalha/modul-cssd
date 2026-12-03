@echo off
title SIM Alat CSSD - RS Kemenkes Surabaya
echo Menyalakan server SIM Alat CSSD...

:: Menggunakan PHP 8.5 dari Laragon
set "PATH=C:\laragon\bin\php\php-8.5.12-Win32-vs17-x64;%PATH%"

:: Buka browser secara otomatis
start "" http://127.0.0.1:8000

echo.
echo ========================================================
echo   Server berjalan di http://127.0.0.1:8000
echo   Jangan tutup jendela ini saat membuka aplikasi.
echo   Untuk menghentikan server, cukup tutup jendela ini.
echo ========================================================
echo.

php artisan serve --host=127.0.0.1 --port=8000
