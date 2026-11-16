@echo off
title Kopor - Kopi Kantor Server
echo ===================================================
echo         KOPOR (KOPI KANTOR) - SERVER LOCAL
echo ===================================================
echo.

set PHP_BIN=php
if exist "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" (
    set PHP_BIN="C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe"
)

echo Memulai server Kopor pada http://localhost:8000 ...
echo - Customer Web: http://localhost:8000
echo - Customer Demo QR Meja: http://localhost:8000/?ruangan=Lt.%%202%%20-%%20Open%%20Workspace%%20A^&meja=Meja%%20A-03
echo - Admin Dashboard: http://localhost:8000/admin.php
echo.
echo Tekan CTRL+C untuk menghentikan server.
echo ===================================================

%PHP_BIN% -S 127.0.0.1:8000
pause
