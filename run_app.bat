@echo off
title DjangoSpark SL - Web Server
echo ====================================================
echo        Starting DjangoSpark SL Local Web Server
echo ====================================================
echo.
echo Server starting at: http://localhost:8000
echo Opening your browser automatically...
echo Press Ctrl+C in this window anytime to stop the server.
echo.

if exist "C:\xampp\php\php.exe" (
    start http://localhost:8000
    "C:\xampp\php\php.exe" -S localhost:8000
) else (
    where php >nul 2>nul
    if %errorlevel% equ 0 (
        start http://localhost:8000
        php -S localhost:8000
    ) else (
        echo [ERROR] PHP executable not found at C:\xampp\php\php.exe.
        echo Please make sure XAMPP is installed.
        pause
    )
)
