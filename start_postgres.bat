@echo off
title Start PostgreSQL 17 Service
echo ====================================================
echo       Starting PostgreSQL 17 Windows Service
echo ====================================================
echo.
net start postgresql-x64-17
if %errorlevel% neq 0 (
    echo.
    echo [ERROR] Could not start service.
    echo Please RIGHT-CLICK this file and select "Run as administrator".
) else (
    echo.
    echo [SUCCESS] PostgreSQL 17 is now RUNNING!
    echo You can now return to pgAdmin, reconnect, and create your database.
)
echo.
pause
