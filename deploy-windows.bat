@echo off
setlocal EnableExtensions
title Zyra POS — One-Click Windows Deploy & Launch

cd /d "%~dp0"

echo ========================================================================
echo   ZYRA POS — ONE-CLICK WINDOWS DEPLOYMENT
echo   Angular 19 + Laravel 11 + MySQL 8 (Client) + PostgreSQL 16 (Central)
echo   Working Directory: %CD%
echo ========================================================================
echo.

:: ========================================================================
:: 1. AUTO-DETECT PHP, COMPOSER, NODE, MYSQL, AND POSTGRESQL BINARIES
:: ========================================================================
set "PHP_BIN="
set "MYSQL_BIN="
set "MYSQLD_BIN="
set "PSQL_BIN="

:: Check PATH first, then common XAMPP / Laragon / Program Files paths
for %%P in (php.exe) do if not "%%~$PATH:P"=="" set "PHP_BIN=%%~$PATH:P"
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" (set "PHP_BIN=C:\xampp\php\php.exe" & set "PATH=C:\xampp\php;%PATH%")
if not defined PHP_BIN if exist "D:\xampp\php\php.exe" (set "PHP_BIN=D:\xampp\php\php.exe" & set "PATH=D:\xampp\php;%PATH%")

for %%M in (mysql.exe) do if not "%%~$PATH:M"=="" set "MYSQL_BIN=%%~$PATH:M"
if not defined MYSQL_BIN if exist "C:\xampp\mysql\bin\mysql.exe" (set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe" & set "MYSQLD_BIN=C:\xampp\mysql\bin\mysqld.exe" & set "PATH=C:\xampp\mysql\bin;%PATH%")
if not defined MYSQL_BIN if exist "D:\xampp\mysql\bin\mysql.exe" (set "MYSQL_BIN=D:\xampp\mysql\bin\mysql.exe" & set "MYSQLD_BIN=D:\xampp\mysql\bin\mysqld.exe" & set "PATH=D:\xampp\mysql\bin;%PATH%")
if not defined MYSQL_BIN (
    for /d %%D in ("C:\Program Files\MySQL\MySQL Server *") do (
        if exist "%%~fD\bin\mysql.exe" set "MYSQL_BIN=%%~fD\bin\mysql.exe"
    )
)

for %%G in (psql.exe) do if not "%%~$PATH:G"=="" set "PSQL_BIN=%%~$PATH:G"
if not defined PSQL_BIN (
    for /d %%D in ("C:\Program Files\PostgreSQL\*") do (
        if exist "%%~fD\bin\psql.exe" (set "PSQL_BIN=%%~fD\bin\psql.exe" & set "PATH=%%~fD\bin;%PATH%")
    )
)
if not defined PSQL_BIN (
    for /d %%D in ("D:\Program Files\PostgreSQL\*") do (
        if exist "%%~fD\bin\psql.exe" (set "PSQL_BIN=%%~fD\bin\psql.exe" & set "PATH=%%~fD\bin;%PATH%")
    )
)

echo [1/7] Checking prerequisites...
if not defined PHP_BIN (
    echo   [ERROR] PHP 8.3+ not found in PATH or C:\xampp\php / D:\xampp\php.
    echo           Install XAMPP or PHP 8.3+ and re-run deploy-windows.bat.
    pause
    exit /b 1
)
where composer >nul 2>&1 || (
    echo   [ERROR] Composer not found. Install from https://getcomposer.org and re-run.
    pause
    exit /b 1
)
where node >nul 2>&1 || (
    echo   [ERROR] Node.js 20+ not found. Install from https://nodejs.org and re-run.
    pause
    exit /b 1
)
echo   [OK] PHP: %PHP_BIN%
if defined MYSQL_BIN (echo   [OK] MySQL CLI: %MYSQL_BIN%) else (echo   [WARN] mysql.exe not auto-found; will skip auto-CREATE DATABASE for MySQL if unreachable.)
if defined PSQL_BIN (echo   [OK] PostgreSQL CLI: %PSQL_BIN%) else (echo   [WARN] psql.exe not auto-found; will skip auto-CREATE DATABASE for PostgreSQL if unreachable.)
echo.

:: ========================================================================
:: 2. CONFIGURATION PROMPTS (Press ENTER to accept XAMPP/Local defaults)
:: ========================================================================
set "MYSQL_HOST=127.0.0.1"
set "MYSQL_PORT=3306"
set "MYSQL_DB=zyra_pos_client"
set "MYSQL_USER=root"
set "MYSQL_PASS="

set "PG_HOST=127.0.0.1"
set "PG_PORT=5432"
set "PG_DB=zyra_pos_central"
set "PG_USER=postgres"
set "PG_PASS=postgres"

set "BRANCH_CODE=BR-001"
set "BRANCH_NAME=Flagship Counter"
set "VERTICAL=retail"

if /I "%~1"=="--unattended" goto :skip_prompts
if /I "%~1"=="-y" goto :skip_prompts

echo [2/7] Database & Branch Configuration (press ENTER to keep defaults):
set /p "MYSQL_HOST=  MySQL Client Host [%MYSQL_HOST%]: "
set /p "MYSQL_PORT=  MySQL Client Port [%MYSQL_PORT%]: "
set /p "MYSQL_DB=  MySQL Client Database [%MYSQL_DB%]: "
set /p "MYSQL_USER=  MySQL Client Username [%MYSQL_USER%]: "
set /p "MYSQL_PASS=  MySQL Client Password [blank for XAMPP]: "
echo.
set /p "PG_HOST=  PostgreSQL Central Host [%PG_HOST%]: "
set /p "PG_PORT=  PostgreSQL Central Port [%PG_PORT%]: "
set /p "PG_DB=  PostgreSQL Central Database [%PG_DB%]: "
set /p "PG_USER=  PostgreSQL Central Username [%PG_USER%]: "
set /p "PG_PASS=  PostgreSQL Central Password [%PG_PASS%]: "
echo.
set /p "BRANCH_CODE=  Branch Code [%BRANCH_CODE%]: "
set /p "BRANCH_NAME=  Branch Name [%BRANCH_NAME%]: "
set /p "VERTICAL=  Vertical (retail/restaurant/pharmacy/salon) [%VERTICAL%]: "
echo.

:skip_prompts

:: ========================================================================
:: 3. AUTO-START MYSQL & POSTGRESQL SERVICES IF NOT RUNNING
:: ========================================================================
echo [3/7] Ensuring MySQL and PostgreSQL services are running...

:: Try starting MySQL service or XAMPP mysqld
net start MySQL80 >nul 2>&1
net start MySQL >nul 2>&1
net start MariaDB >nul 2>&1
net start mysql >nul 2>&1

:: Check if MySQL port is listening; if not and XAMPP mysqld exists, launch it
netstat -ano | findstr ":%MYSQL_PORT% " | findstr "LISTENING" >nul 2>&1
if errorlevel 1 (
    if defined MYSQLD_BIN (
        echo   Starting XAMPP MySQL daemon in background...
        start "Zyra POS - XAMPP MySQL" /min "%MYSQLD_BIN%" --defaults-file="%MYSQLD_BIN%\..\my.ini" --standalone
        timeout /t 4 /nobreak >nul
    )
)

:: Try starting PostgreSQL Windows services (versions 14-18)
for %%V in (18 17 16 15 14) do (
    net start postgresql-x64-%%V >nul 2>&1
)
echo   [OK] Database service startup checks finished.
echo.

:: ========================================================================
:: 4. AUTO-CREATE MYSQL CLIENT DB & POSTGRESQL CENTRAL DB
:: ========================================================================
echo [4/7] Creating databases if they do not exist...

if defined MYSQL_BIN (
    if "%MYSQL_PASS%"=="" (
        "%MYSQL_BIN%" -h %MYSQL_HOST% -P %MYSQL_PORT% -u %MYSQL_USER% -e "CREATE DATABASE IF NOT EXISTS `%MYSQL_DB%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    ) else (
        "%MYSQL_BIN%" -h %MYSQL_HOST% -P %MYSQL_PORT% -u %MYSQL_USER% -p"%MYSQL_PASS%" -e "CREATE DATABASE IF NOT EXISTS `%MYSQL_DB%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    )
    if errorlevel 1 (
        echo   [WARN] Could not auto-create MySQL DB '%MYSQL_DB%'. Verify MySQL is running and credentials are correct.
    ) else (
        echo   [OK] MySQL client database '%MYSQL_DB%' is ready.
    )
)

if defined PSQL_BIN (
    set "PGPASSWORD=%PG_PASS%"
    "%PSQL_BIN%" -h %PG_HOST% -p %PG_PORT% -U %PG_USER% -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname='%PG_DB%'" 2>nul | findstr "1" >nul
    if errorlevel 1 (
        "%PSQL_BIN%" -h %PG_HOST% -p %PG_PORT% -U %PG_USER% -d postgres -c "CREATE DATABASE \"%PG_DB%\";"
        if errorlevel 1 (
            echo   [WARN] Could not auto-create PostgreSQL DB '%PG_DB%'. Verify PostgreSQL is running and password is correct.
        ) else (
            echo   [OK] Created PostgreSQL central database '%PG_DB%'.
        )
    ) else (
        echo   [OK] PostgreSQL central database '%PG_DB%' already exists.
    )
    set "PGPASSWORD="
)
echo.

:: ========================================================================
:: 5. AUTO-GENERATE backend\.env FILE
:: ========================================================================
echo [5/7] Writing backend\.env configuration...

set "EXISTING_KEY="
if exist "backend\.env" (
    for /f "tokens=1,* delims==" %%A in ('findstr /B "APP_KEY=base64:" "backend\.env" 2^>nul') do set "EXISTING_KEY=%%B"
)

(
    echo APP_NAME="Zyra POS"
    echo APP_ENV=local
    echo APP_KEY=%EXISTING_KEY%
    echo APP_DEBUG=true
    echo APP_TIMEZONE=UTC
    echo APP_URL=http://127.0.0.1:8000
    echo.
    echo LOG_CHANNEL=stack
    echo LOG_LEVEL=debug
    echo.
    echo DB_CONNECTION=mysql_client
    echo DB_CLIENT_HOST=%MYSQL_HOST%
    echo DB_CLIENT_PORT=%MYSQL_PORT%
    echo DB_CLIENT_DATABASE=%MYSQL_DB%
    echo DB_CLIENT_USERNAME=%MYSQL_USER%
    echo DB_CLIENT_PASSWORD=%MYSQL_PASS%
    echo.
    echo DB_CENTRAL_HOST=%PG_HOST%
    echo DB_CENTRAL_PORT=%PG_PORT%
    echo DB_CENTRAL_DATABASE=%PG_DB%
    echo DB_CENTRAL_USERNAME=%PG_USER%
    echo DB_CENTRAL_PASSWORD=%PG_PASS%
    echo.
    echo POS_BRANCH_CODE=%BRANCH_CODE%
    echo POS_BRANCH_NAME="%BRANCH_NAME%"
    echo POS_VERTICAL=%VERTICAL%
    echo POS_CURRENCY=USD
    echo POS_TAX_RATE=8.5
    echo POS_SYNC_ENABLED=true
    echo POS_SYNC_BATCH_SIZE=100
    echo POS_SYNC_MAX_RETRIES=5
    echo.
    echo SESSION_DRIVER=file
    echo CACHE_STORE=file
    echo QUEUE_CONNECTION=sync
    echo.
    echo FRONTEND_URL=http://localhost:4200
    echo SANCTUM_STATEFUL_DOMAINS=localhost:4200,127.0.0.1:4200
) > "backend\.env"
echo   [OK] backend\.env configured.
echo.

:: ========================================================================
:: 6. INSTALL LARAVEL & ANGULAR DEPENDENCIES + MIGRATE BOTH DATABASES
:: ========================================================================
echo [6/7] Installing dependencies & migrating MySQL + PostgreSQL...

pushd backend
if not exist "vendor\autoload.php" (
    echo   Installing Laravel PHP packages via Composer...
    call composer install --no-interaction --prefer-dist
    if errorlevel 1 (
        echo   [ERROR] composer install failed. Ensure PHP extensions pdo_mysql and pdo_pgsql are enabled in php.ini.
        popd
        pause
        exit /b 1
    )
)
if "%EXISTING_KEY%"=="" (
    call "%PHP_BIN%" artisan key:generate --force
)

echo   Running dual-database migrations (MySQL Client + PostgreSQL Central) & seeding demo data...
call "%PHP_BIN%" artisan pos:migrate --seed
if errorlevel 1 (
    echo   [WARN] Dual-database migration reported an error. Check php.ini has extension=pdo_pgsql and extension=pdo_mysql enabled.
)
popd

pushd frontend
if not exist "node_modules" (
    echo   Installing Angular 19 packages via npm...
    call npm install
    if errorlevel 1 (
        echo   [ERROR] npm install failed.
        popd
        pause
        exit /b 1
    )
)
popd
echo   [OK] Dependencies and databases ready!
echo.

:: ========================================================================
:: 7. LAUNCH LARAVEL API, SYNC WORKER & ANGULAR FRONTEND
:: ========================================================================
echo [7/7] Launching Zyra POS services...

start "Zyra POS - Laravel API (Port 8000)" cmd /k "cd /d "%~dp0backend" && php artisan serve --host=127.0.0.1 --port=8000"
start "Zyra POS - MySQL->PostgreSQL Sync Worker" cmd /k "cd /d "%~dp0backend" && php artisan schedule:work"
start "Zyra POS - Angular 19 Frontend (Port 4200)" cmd /k "cd /d "%~dp0frontend" && npm start"

echo.
echo ========================================================================
echo   ZYRA POS IS STARTING!
echo   Frontend : http://localhost:4200
echo   API      : http://127.0.0.1:8000/api/v1
echo   Client DB: MySQL (%MYSQL_HOST%:%MYSQL_PORT%/%MYSQL_DB%)
echo   Central  : PostgreSQL (%PG_HOST%:%PG_PORT%/%PG_DB%)
echo   Demo Login: owner@zyrapos.local / password123 (Manager PIN: 1234)
echo ========================================================================
echo.
echo Opening http://localhost:4200 in 8 seconds...
timeout /t 8 /nobreak >nul
start http://localhost:4200
endlocal
