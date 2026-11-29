@echo off
chcp 65001 >nul
cd /d "%~dp0"
title An Toan Giao Thong - Server

echo ==========================================
echo    TRO CHOI AN TOAN GIAO THONG
echo ==========================================
echo.
echo  Dia chi IP cua may nay trong mang noi bo:
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do echo     http:%%a:8000
echo.
echo  - Man chieu : http://localhost:8000/screen
echo  - MC        : http://localhost:8000/host   (mat khau trong file .env)
echo  - Dien thoai: quet ma QR tren man chieu
echo.
echo  Neu Windows hoi "Allow access" thi bam Allow (Cho phep).
echo  Dong cua so nay de tat server.
echo ==========================================
echo.

php artisan serve --host=0.0.0.0 --port=8000
pause
