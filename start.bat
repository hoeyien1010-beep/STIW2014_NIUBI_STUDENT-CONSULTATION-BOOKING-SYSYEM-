@echo off
setlocal EnableExtensions EnableDelayedExpansion
title Student Consultation Booking System - Launcher

set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"
set "PORT=8080"
set "URL=http://localhost:%PORT%"
set "CACHE_DIR=%LOCALAPPDATA%\niubi_consultation"
set "CACHE_FILE=%CACHE_DIR%\xampp_path.txt"
set "XAMPP_DIR="

echo ============================================================
echo   Student Consultation Booking System - Portable Launcher
echo ============================================================
echo.

:: 1) Check cached XAMPP path from a previous run
if exist "%CACHE_FILE%" (
    set /p CACHED=<"%CACHE_FILE%"
    if exist "!CACHED!\php\php.exe" if exist "!CACHED!\mysql\bin\mysqld.exe" (
        set "XAMPP_DIR=!CACHED!"
    )
)

:: 2) Check common install directories
if not defined XAMPP_DIR (
    for %%D in (
        "C:\xampp"
        "D:\xampp"
        "E:\xampp"
        "F:\xampp"
        "%USERPROFILE%\xampp"
        "%ProgramFiles%\xampp"
        "%ProgramFiles(x86)%\xampp"
    ) do (
        if not defined XAMPP_DIR (
            if exist "%%~D\php\php.exe" if exist "%%~D\mysql\bin\mysqld.exe" (
                set "XAMPP_DIR=%%~D"
            )
        )
    )
)

:: 3) Check Windows Registry
if not defined XAMPP_DIR (
    for /f "tokens=2,*" %%A in ('reg query "HKLM\SOFTWARE\xampp" /v Install_Dir 2^>nul ^| findstr /i "Install_Dir"') do (
        if exist "%%B\php\php.exe" if exist "%%B\mysql\bin\mysqld.exe" (
            set "XAMPP_DIR=%%B"
        )
    )
)
if not defined XAMPP_DIR (
    for /f "tokens=2,*" %%A in ('reg query "HKLM\SOFTWARE\WOW6432Node\xampp" /v Install_Dir 2^>nul ^| findstr /i "Install_Dir"') do (
        if exist "%%B\php\php.exe" if exist "%%B\mysql\bin\mysqld.exe" (
            set "XAMPP_DIR=%%B"
        )
    )
)

:: 4) Prompt user once if XAMPP was not auto-detected
if defined XAMPP_DIR goto XAMPP_FOUND

echo [!] XAMPP was not detected automatically.
echo     Tip: If you have Docker installed, run: docker compose up
echo.
:PROMPT_XAMPP
set /p "USER_XAMPP=Enter your XAMPP folder path (e.g. D:\Apps\xampp) or Q to quit: "
if /i "!USER_XAMPP!"=="Q" exit /b 1
set "USER_XAMPP=!USER_XAMPP:"=!"
if "!USER_XAMPP:~-1!"=="\" set "USER_XAMPP=!USER_XAMPP:~0,-1!"
if exist "!USER_XAMPP!\php\php.exe" if exist "!USER_XAMPP!\mysql\bin\mysqld.exe" (
    set "XAMPP_DIR=!USER_XAMPP!"
    goto XAMPP_FOUND
)
echo [X] Could not find php\php.exe and mysql\bin\mysqld.exe in "!USER_XAMPP!".
echo.
goto PROMPT_XAMPP

:XAMPP_FOUND

:: Save detected path for next time
if not exist "%CACHE_DIR%" mkdir "%CACHE_DIR%" >nul 2>&1
>"%CACHE_FILE%" echo !XAMPP_DIR!

set "PHP_EXE=%XAMPP_DIR%\php\php.exe"
set "MYSQLD_EXE=%XAMPP_DIR%\mysql\bin\mysqld.exe"
set "MY_INI=%XAMPP_DIR%\mysql\bin\my.ini"

:: Detect configured MySQL port from my.ini (defaults to 3306 if unspecified)
set "DETECTED_DB_PORT="
if exist "%MY_INI%" (
    for /f "usebackq delims=" %%P in (`powershell -NoProfile -Command "$c = Get-Content -LiteralPath '%MY_INI%' -Raw; if ($c -match '(?ms)\[mysqld\].*?^\s*port\s*=\s*(\d+)') { $Matches[1] }"`) do (
        set "DETECTED_DB_PORT=%%P"
    )
)

echo [OK] Using XAMPP at: %XAMPP_DIR%
if defined DETECTED_DB_PORT (
    echo [OK] Detected MySQL port from my.ini: %DETECTED_DB_PORT%
    set "DB_PORT=%DETECTED_DB_PORT%"
) else (
    echo [i] Using auto-detected MySQL port (3307/3306 fallback in api\config.php)
)

:: Ensure MySQL is running
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    echo [..] Starting MySQL...
    if exist "%XAMPP_DIR%\mysql_start.bat" (
        start "" /min cmd /c ""%XAMPP_DIR%\mysql_start.bat""
    ) else (
        start "" /min "%MYSQLD_EXE%" --defaults-file="%MY_INI%" --standalone
    )

    set "READY=0"
    for /l %%I in (1,1,15) do (
        if "!READY!"=="0" (
            powershell -NoProfile -Command "$ports = @(); if ($env:DB_PORT) { $ports += [int]$env:DB_PORT }; $ports += 3307, 3306; foreach ($p in ($ports | Select-Object -Unique)) { try { $t = New-Object Net.Sockets.TcpClient('127.0.0.1', $p); $t.Close(); exit 0 } catch {} }; exit 1" >nul 2>&1
            if not errorlevel 1 (
                set "READY=1"
            ) else (
                timeout /t 1 /nobreak >nul
            )
        )
    )
    if "!READY!"=="1" (
        echo [OK] MySQL is running.
    ) else (
        echo [!] MySQL took longer than expected to start. Open XAMPP Control Panel if needed.
    )
) else (
    echo [OK] MySQL is already running.
)

:: Open browser shortly after server starts
echo.
echo [..] Starting PHP server at %URL%
echo      Database will auto-create and seed on first request (no phpMyAdmin needed).
echo      Press Ctrl+C in this window to stop the server.
echo.

start "" cmd /c "timeout /t 2 /nobreak >nul && start "" "%URL%""

"%PHP_EXE%" -S 127.0.0.1:%PORT% -t "%APP_DIR%"

endlocal
