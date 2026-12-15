@echo off
setlocal EnableExtensions EnableDelayedExpansion

echo ============================================================================
echo    SIGNATURE ERP + POS SYSTEMS - XAMPP APACHE VIRTUALHOST ONE-CLICK SETUP
echo ============================================================================
echo.

set "ROOT_DIR=%~dp0"
if "%ROOT_DIR:~-1%"=="\" set "ROOT_DIR=%ROOT_DIR:~0,-1%"
set "BACKEND_DIR=%ROOT_DIR%\backend"
set "FRONTEND_DIR=%ROOT_DIR%\frontend"

REM 1. Detect XAMPP installation directory
set "XAMPP_DIR=C:\xampp"
if not exist "%XAMPP_DIR%\apache\conf\httpd.conf" (
    if exist "D:\xampp\apache\conf\httpd.conf" set "XAMPP_DIR=D:\xampp"
)
if not exist "%XAMPP_DIR%\apache\conf\httpd.conf" (
    echo [ERROR] Could not locate XAMPP at C:\xampp or D:\xampp.
    echo         Please install XAMPP or set XAMPP_DIR before running this script.
    pause
    exit /b 1
)

set "HTTPD_EXE=%XAMPP_DIR%\apache\bin\httpd.exe"
set "PHP_EXE=%XAMPP_DIR%\php\php.exe"

echo [OK] Project Root : %ROOT_DIR%
echo [OK] XAMPP Path   : %XAMPP_DIR%
echo.

REM 2. Build Angular 19 Production Bundle (uses relative /api/v1 on same Apache host)
echo [1/4] Building ADOM Frontend production bundle (Angular 19)...
pushd "%FRONTEND_DIR%"
if not exist "node_modules" (
    echo   Installing frontend packages...
    call npm install
    if errorlevel 1 (
        popd
        echo [ERROR] npm install failed.
        pause
        exit /b 1
    )
)
call npm run build -- --configuration production
if errorlevel 1 (
    popd
    echo [ERROR] Angular production build failed.
    pause
    exit /b 1
)
popd

REM 3. Prepare Laravel writable directories & clear config cache
echo [2/4] Preparing Laravel backend directories and clearing stale caches...
if not exist "%BACKEND_DIR%\bootstrap\cache" mkdir "%BACKEND_DIR%\bootstrap\cache"
if not exist "%BACKEND_DIR%\storage\framework\cache\data" mkdir "%BACKEND_DIR%\storage\framework\cache\data"
if not exist "%BACKEND_DIR%\storage\framework\sessions" mkdir "%BACKEND_DIR%\storage\framework\sessions"
if not exist "%BACKEND_DIR%\storage\framework\views" mkdir "%BACKEND_DIR%\storage\framework\views"
if not exist "%BACKEND_DIR%\storage\logs" mkdir "%BACKEND_DIR%\storage\logs"

if exist "%PHP_EXE%" (
    pushd "%BACKEND_DIR%"
    "%PHP_EXE%" artisan config:clear >nul 2>&1
    "%PHP_EXE%" artisan route:clear >nul 2>&1
    "%PHP_EXE%" artisan view:clear >nul 2>&1
    popd
)

REM 4. Deploy Angular SPA + Configure Apache httpd.conf, httpd-vhosts.conf & Windows hosts
echo [3/4] Deploying SPA to backend\public and configuring Apache VirtualHost...
powershell -NoProfile -ExecutionPolicy Bypass -File "%ROOT_DIR%\apache\install-xampp-vhost.ps1" -RootDir "%ROOT_DIR%" -XamppDir "%XAMPP_DIR%"
if errorlevel 1 (
    echo [ERROR] XAMPP VirtualHost setup failed. Try right-clicking and choosing 'Run as administrator'.
    pause
    exit /b 1
)

REM 5. Validate Apache configuration syntax
echo [4/4] Verifying Apache configuration syntax (httpd -t)...
"%HTTPD_EXE%" -t
if errorlevel 1 (
    echo [WARN] Apache syntax check reported an issue. Check %XAMPP_DIR%\apache\conf\extra\httpd-vhosts.conf
) else (
    echo   [OK] Apache configuration syntax is valid!
)

echo.
echo ============================================================================
echo   XAMPP APACHE HOSTING READY - NO MORE CMD SERVERS NEEDED!
echo ============================================================================
echo   1. Open XAMPP Control Panel and click START on:
echo        - Apache
echo        - MySQL
echo      (If Apache was already running, click Stop then Start to load the vhost.)
echo.
echo   2. Open Signature ERP + POS directly in your browser:
echo        - http://adom.local           (VirtualHost on Port 80)
echo        - http://localhost:8088       (Direct Port 8088 - works immediately)
echo        - http://localhost/phpmyadmin (Preserved for database admin)
echo.
echo   Login: Davidadom / Davidadom@2424  (Manager PIN: 1234)
echo ============================================================================
echo.
pause
