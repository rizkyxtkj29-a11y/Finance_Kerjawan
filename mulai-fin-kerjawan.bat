@echo off
title Fin Kerjawan - Server Lokal BUMKalurahan Triharjo
cd /d "%~dp0"

echo ========================================================
echo   FIN KERJAWAN - BUMKalurahan Triharjo
echo   Kelola Keuangan, Pantau Keuntungan, Bangun Transparansi
echo ========================================================
echo.

for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /i "IPv4"') do (
    for /f "tokens=1" %%b in ("%%a") do (
        echo Alamat akses dari HP/Laptop lain di Wi-Fi yang sama:
        echo   http://%%b:8000
    )
)

echo.
echo Alamat akses di komputer ini:
echo   http://localhost:8000
echo.
echo Jangan tutup jendela ini selama aplikasi sedang digunakan.
echo Tekan Ctrl+C untuk menghentikan server.
echo ========================================================
echo.

start "" http://localhost:8000
php -d opcache.enable_cli=0 artisan serve --host=0.0.0.0 --port=8000
pause
