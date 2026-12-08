@echo off
setlocal EnableExtensions
title Zyra POS - Smart One-Click Windows Deployer

cd /d "%~dp0"

echo ========================================================================
echo   ZYRA POS - SMART ONE-CLICK WINDOWS DEPLOYMENT
echo   Angular 19 + Laravel 11 + MySQL 8 (Client) + PostgreSQL 16/18 (Central)
echo   Deploy Path: %CD%
echo ========================================================================
echo.

:: ========================================================================
:: 1. DETECT SYSTEM SPECS (OS VERSION, BUILD, 64/32-BIT ARCH, RAM)
:: ========================================================================
echo [1/9] Inspecting target Windows system...

set "OS_ARCH=x64"
if /I "%PROCESSOR_ARCHITECTURE%"=="x86" (
    if not defined PROCESSOR_ARCHITEW6432 set "OS_ARCH=x86"
)

set "OS_MAJOR=10"
set "OS_BUILD=19045"
set "RAM_GB=8"
set "SYSTEM_TIER=modern"

for /f "usebackq delims=" %%I in (`powershell -NoProfile -Command "$v=[System.Environment]::OSVersion.Version; $ram=[math]::Round((Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory/1GB); Write-Output ($v.Major.ToString() + '|' + $v.Build.ToString() + '|' + $ram)" 2^>nul`) do (
    for /f "tokens=1,2,3 delims=|" %%A in ("%%I") do (
        set "OS_MAJOR=%%A"
        set "OS_BUILD=%%B"
        set "RAM_GB=%%C"
    )
)

:: Classify system tier for version selection and safe fallbacks
if "%OS_ARCH%"=="x86" set "SYSTEM_TIER=legacy"
if %OS_MAJOR% LSS 10 set "SYSTEM_TIER=legacy"
if %OS_MAJOR% EQU 10 if %OS_BUILD% LSS 19041 set "SYSTEM_TIER=legacy"
if %RAM_GB% LSS 4 set "SYSTEM_TIER=low_spec"

if "%SYSTEM_TIER%"=="modern" (
    set "TARGET_NODE_WINGET=OpenJS.NodeJS.LTS"
    set "TARGET_NODE_URL=https://nodejs.org/dist/v22.14.0/node-v22.14.0-x64.msi"
    set "TARGET_PHP_WINGET=PHP.PHP.8.3"
    set "TARGET_MYSQL_WINGET=Oracle.MySQL"
    set "TARGET_PG_WINGET=PostgreSQL.PostgreSQL.16"
    set "SYNC_BATCH_SIZE=100"
    set "NODE_MEM_MB=4096"
) else (
    echo   [INFO] Older/low-spec system detected ^(%OS_ARCH%, Win %OS_MAJOR%.%OS_BUILD%, %RAM_GB%GB RAM^)
    echo          Activating compatible fallback versions and low-memory tuning!
    set "TARGET_NODE_WINGET=OpenJS.NodeJS.LTS"
    if "%OS_ARCH%"=="x86" (
        set "TARGET_NODE_URL=https://nodejs.org/dist/v20.18.3/node-v20.18.3-x86.msi"
    ) else (
        set "TARGET_NODE_URL=https://nodejs.org/dist/v20.18.3/node-v20.18.3-x64.msi"
    )
    set "TARGET_PHP_WINGET=PHP.PHP.8.2"
    set "TARGET_MYSQL_WINGET=MariaDB.Server"
    set "TARGET_PG_WINGET=PostgreSQL.PostgreSQL.14"
    set "SYNC_BATCH_SIZE=25"
    set "NODE_MEM_MB=1536"
)

echo   [OK] Architecture : %OS_ARCH%
echo   [OK] Windows Build: %OS_MAJOR%.%OS_BUILD%
echo   [OK] System Memory: %RAM_GB% GB
echo   [OK] Profile      : %SYSTEM_TIER% (Batch=%SYNC_BATCH_SIZE%, NodeMem=%NODE_MEM_MB%MB)
echo.

:: ========================================================================
:: 2. DETECT INTERNET CONNECTIVITY AND PULL LATEST APP VERSION
:: ========================================================================
echo [2/9] Checking internet connectivity...

set "HAS_INTERNET=0"
powershell -NoProfile -Command "try { $r = Invoke-WebRequest -Uri 'https://github.com' -Method Head -TimeoutSec 5 -UseBasicParsing; if ($r.StatusCode -ge 200) { exit 0 } else { exit 1 } } catch { exit 1 }" >nul 2>&1
if not errorlevel 1 set "HAS_INTERNET=1"

if "%HAS_INTERNET%"=="0" (
    ping -n 1 -w 2000 1.1.1.1 >nul 2>&1
    if not errorlevel 1 set "HAS_INTERNET=1"
)

if "%HAS_INTERNET%"=="1" (
    echo   [OK] Internet detected - ONLINE deployment mode.
    where git >nul 2>&1
    if not errorlevel 1 (
        if exist ".git" (
            echo   Checking for latest Zyra POS release from GitHub...
            git fetch origin >nul 2>&1
            git pull --ff-only >nul 2>&1
            if errorlevel 1 (
                echo   [INFO] Local edits detected or already up-to-date; keeping local files.
            ) else (
                echo   [OK] App updated to latest GitHub version!
            )
        )
    )
) else (
    echo   [WARN] No internet connection - OFFLINE fallback mode.
    echo          Will use already-installed local runtimes, caches, and local MySQL DB.
)
echo.

:: ========================================================================
:: 3. DETECT EXISTING TOOLS AND AUTO-INSTALL MISSING RUNTIMES + DATABASES
:: ========================================================================
echo [3/9] Detecting PHP, Composer, Node.js, MySQL, and PostgreSQL...
call :detect_binaries

set "HAS_WINGET=0"
where winget >nul 2>&1
if not errorlevel 1 set "HAS_WINGET=1"

if "%HAS_INTERNET%"=="1" (
    :: --- Node.js ---
    where node >nul 2>&1
    if errorlevel 1 (
        echo   [INSTALL] Node.js not found - installing %TARGET_NODE_WINGET%...
        if "%HAS_WINGET%"=="1" (
            winget install -e --id %TARGET_NODE_WINGET% --accept-package-agreements --accept-source-agreements --silent
        ) else (
            echo   [FALLBACK] winget unavailable; downloading Node.js MSI directly ^(%OS_ARCH%^)...
            powershell -NoProfile -Command "Invoke-WebRequest -Uri '%TARGET_NODE_URL%' -OutFile '%TEMP%\zyra-node.msi'"
            if exist "%TEMP%\zyra-node.msi" msiexec /i "%TEMP%\zyra-node.msi" /qn /norestart
        )
        call :refresh_path
    )

    :: --- PHP ---
    if not defined PHP_BIN (
        echo   [INSTALL] PHP not found - installing %TARGET_PHP_WINGET% ^(fallback XAMPP if needed^)...
        if "%HAS_WINGET%"=="1" (
            winget install -e --id %TARGET_PHP_WINGET% --accept-package-agreements --accept-source-agreements --silent
            if errorlevel 1 (
                echo   [FALLBACK] Trying XAMPP package for PHP + MySQL bundle...
                winget install -e --id ApacheFriends.Xampp.8.2 --accept-package-agreements --accept-source-agreements --silent
            )
        )
        call :refresh_path
        call :detect_binaries
    )

    :: --- Composer ---
    where composer >nul 2>&1
    if errorlevel 1 (
        if not exist "backend\composer.phar" (
            echo   [INSTALL] Composer not found - installing Composer...
            if "%HAS_WINGET%"=="1" (
                winget install -e --id Composer.Composer --accept-package-agreements --accept-source-agreements --silent
            )
            call :refresh_path
            where composer >nul 2>&1
            if errorlevel 1 if defined PHP_BIN (
                echo   [FALLBACK] Downloading composer.phar directly into backend\...
                powershell -NoProfile -Command "Invoke-WebRequest -Uri 'https://getcomposer.org/composer-stable.phar' -OutFile '%CD%\backend\composer.phar'"
                if exist "backend\composer.phar" echo   [OK] Downloaded backend\composer.phar
            )
        )
    )

    :: --- MySQL (Client DB) ---
    if not defined MYSQL_BIN (
        echo   [INSTALL] MySQL not found - installing %TARGET_MYSQL_WINGET%...
        if "%HAS_WINGET%"=="1" (
            winget install -e --id %TARGET_MYSQL_WINGET% --accept-package-agreements --accept-source-agreements --silent
            if errorlevel 1 (
                echo   [FALLBACK] Trying MariaDB Server as MySQL-compatible client DB...
                winget install -e --id MariaDB.Server --accept-package-agreements --accept-source-agreements --silent
            )
        )
        call :refresh_path
        call :detect_binaries
    )

    :: --- PostgreSQL (Central Sync DB) ---
    if not defined PSQL_BIN (
        echo   [INSTALL] PostgreSQL not found - installing %TARGET_PG_WINGET%...
        if "%HAS_WINGET%"=="1" (
            winget install -e --id %TARGET_PG_WINGET% --accept-package-agreements --accept-source-agreements --silent
            if errorlevel 1 (
                echo   [FALLBACK] Trying PostgreSQL 14 LTS for older Windows compatibility...
                winget install -e --id PostgreSQL.PostgreSQL.14 --accept-package-agreements --accept-source-agreements --silent
            )
        )
        call :refresh_path
        call :detect_binaries
    )
)

:: Verify minimum requirements after auto-install pass
if not defined PHP_BIN (
    echo   [ERROR] PHP 8.2+ is still not installed. Connect to the internet or install XAMPP/PHP first.
    pause
    exit /b 1
)
where node >nul 2>&1 || (
    echo   [ERROR] Node.js is still not installed. Connect to the internet or install Node.js 20+ first.
    pause
    exit /b 1
)

:: Auto-enable required PHP extensions in php.ini (handles XAMPP and standalone PHP)
echo   Checking PHP extensions (pdo_mysql, pdo_pgsql, pgsql, mbstring, zip)...
powershell -NoProfile -Command "$php='%PHP_BIN%'; $line = (& $php --ini | Select-String 'Loaded Configuration File:'); $ini = if ($line) { ($line.ToString() -split 'File:\s*', 2)[1].Trim() } else { '' }; if (-not ($ini -and (Test-Path $ini))) { $cand = Join-Path (Split-Path $php) 'php.ini'; if (Test-Path $cand) { $ini = $cand } }; if ($ini -and (Test-Path $ini)) { $c = Get-Content $ini -Raw; foreach ($ext in @('pdo_mysql','mysqli','pdo_pgsql','pgsql','mbstring','openssl','fileinfo','zip','intl','gd','curl')) { $c = $c -replace ('(?m)^;\s*extension\s*=\s*' + $ext + '\b'), ('extension=' + $ext); }; Set-Content -Path $ini -Value $c -Encoding ASCII; Write-Output ('  [OK] Enabled PHP extensions in ' + $ini); } else { Write-Output '  [INFO] php.ini not found automatically; using active PHP config.'; }"

echo   [OK] PHP       : %PHP_BIN%
if defined MYSQL_BIN (echo   [OK] MySQL CLI : %MYSQL_BIN%) else (echo   [WARN] MySQL CLI not found; local MySQL auto-DB creation skipped.)
if defined PSQL_BIN  (echo   [OK] PgSQL CLI : %PSQL_BIN%)  else (echo   [WARN] PostgreSQL CLI not found; offline-queue mode will keep POS selling.)
echo.

:: ========================================================================
:: 4. CONFIGURATION PROMPTS (Press ENTER to keep XAMPP/Local defaults)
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

echo [4/9] Database and Branch Configuration (press ENTER to accept defaults):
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
:: 5. AUTO-START MYSQL AND POSTGRESQL SERVICES
:: ========================================================================
echo [5/9] Starting MySQL and PostgreSQL services...

for %%S in (MySQL80 MySQL84 MySQL MariaDB mysql) do net start %%S >nul 2>&1

netstat -ano | findstr ":%MYSQL_PORT% " | findstr "LISTENING" >nul 2>&1
if errorlevel 1 (
    if defined MYSQLD_BIN (
        echo   Starting XAMPP MySQL daemon in background...
        start "Zyra POS - XAMPP MySQL" /min "%MYSQLD_BIN%" --defaults-file="%MYSQLD_BIN%\..\my.ini" --standalone
        timeout /t 4 /nobreak >nul
    )
)

for %%V in (18 17 16 15 14 13) do net start postgresql-x64-%%V >nul 2>&1
echo   [OK] Database service check complete.
echo.

:: ========================================================================
:: 6. AUTO-CREATE MYSQL CLIENT DB AND POSTGRESQL CENTRAL DB
:: ========================================================================
echo [6/9] Ensuring MySQL and PostgreSQL databases exist...

set "MYSQL_READY=0"
if defined MYSQL_BIN (
    if "%MYSQL_PASS%"=="" (
        "%MYSQL_BIN%" -h %MYSQL_HOST% -P %MYSQL_PORT% -u %MYSQL_USER% -e "CREATE DATABASE IF NOT EXISTS `%MYSQL_DB%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >nul 2>&1
    ) else (
        "%MYSQL_BIN%" -h %MYSQL_HOST% -P %MYSQL_PORT% -u %MYSQL_USER% -p"%MYSQL_PASS%" -e "CREATE DATABASE IF NOT EXISTS `%MYSQL_DB%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >nul 2>&1
    )
    if not errorlevel 1 (
        set "MYSQL_READY=1"
        echo   [OK] MySQL client database '%MYSQL_DB%' is ready.
    ) else (
        echo   [WARN] Could not connect to MySQL ^(%MYSQL_HOST%:%MYSQL_PORT%^). Check credentials/service.
    )
)

set "PG_READY=0"
if defined PSQL_BIN (
    set "PGPASSWORD=%PG_PASS%"
    "%PSQL_BIN%" -h %PG_HOST% -p %PG_PORT% -U %PG_USER% -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname='%PG_DB%'" 2>nul | findstr "1" >nul
    if errorlevel 1 (
        "%PSQL_BIN%" -h %PG_HOST% -p %PG_PORT% -U %PG_USER% -d postgres -c "CREATE DATABASE \"%PG_DB%\";" >nul 2>&1
        if not errorlevel 1 (
            set "PG_READY=1"
            echo   [OK] Created PostgreSQL central database '%PG_DB%'.
        ) else (
            echo   [WARN] Could not reach PostgreSQL central ^(%PG_HOST%:%PG_PORT%^). POS will queue syncs locally until central is reachable.
        )
    ) else (
        set "PG_READY=1"
        echo   [OK] PostgreSQL central database '%PG_DB%' is ready.
    )
    set "PGPASSWORD="
)
echo.

:: ========================================================================
:: 7. AUTO-GENERATE backend\.env WITH SYSTEM-TUNED SETTINGS
:: ========================================================================
echo [7/9] Generating backend\.env...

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
    echo POS_SYNC_BATCH_SIZE=%SYNC_BATCH_SIZE%
    echo POS_SYNC_MAX_RETRIES=5
    echo.
    echo SESSION_DRIVER=file
    echo CACHE_STORE=file
    echo QUEUE_CONNECTION=sync
    echo.
    echo FRONTEND_URL=http://localhost:4200
    echo SANCTUM_STATEFUL_DOMAINS=localhost:4200,127.0.0.1:4200
) > "backend\.env"
echo   [OK] backend\.env written (Profile=%SYSTEM_TIER%).
echo.

:: ========================================================================
:: 8. INSTALL LARAVEL AND ANGULAR DEPENDENCIES + MIGRATE BOTH DATABASES
:: ========================================================================
echo [8/9] Installing dependencies and running dual-database migrations...

pushd backend
if not exist "vendor\autoload.php" (
    if "%HAS_INTERNET%"=="1" (
        where composer >nul 2>&1
        if not errorlevel 1 (
            call composer install --no-interaction --prefer-dist
        ) else if exist "composer.phar" (
            call "%PHP_BIN%" composer.phar install --no-interaction --prefer-dist
        )
    ) else (
        echo   [WARN] Offline mode and backend\vendor missing - connect once to download PHP packages.
    )
)

if exist "vendor\autoload.php" (
    if "%EXISTING_KEY%"=="" call "%PHP_BIN%" artisan key:generate --force
    if "%MYSQL_READY%"=="1" if "%PG_READY%"=="1" (
        echo   Migrating MySQL Client + PostgreSQL Central and seeding demo workspace...
        call "%PHP_BIN%" artisan pos:migrate --seed
    ) else if "%MYSQL_READY%"=="1" (
        echo   [FALLBACK] Central PostgreSQL offline - migrating local MySQL Client only ^(outbox sync queued^)...
        call "%PHP_BIN%" artisan migrate --database=mysql_client --path=database/migrations/client --force
        call "%PHP_BIN%" artisan db:seed --force
    ) else (
        echo   [WARN] Skipping migrations because neither MySQL nor PostgreSQL accepted connection yet.
    )
)
popd

pushd frontend
if not exist "node_modules" (
    if "%HAS_INTERNET%"=="1" (
        echo   Installing Angular 19 dependencies via npm...
        set "NODE_OPTIONS=--max-old-space-size=%NODE_MEM_MB%"
        call npm install --no-audit --no-fund
        if errorlevel 1 (
            echo   [FALLBACK] Retrying npm install with --legacy-peer-deps for older Node compatibility...
            call npm install --legacy-peer-deps --no-audit --no-fund
        )
    ) else (
        echo   [WARN] Offline mode and frontend\node_modules missing - connect once to download npm packages.
    )
)
popd
echo   [OK] Build and migration phase complete!
echo.

:: ========================================================================
:: 9. LAUNCH LARAVEL API, SYNC WORKER AND ANGULAR 19 FRONTEND
:: ========================================================================
echo [9/9] Launching Zyra POS services...

start "Zyra POS - Laravel API (Port 8000)" cmd /k "cd /d "%~dp0backend" && php artisan serve --host=127.0.0.1 --port=8000"
start "Zyra POS - MySQL-to-PostgreSQL Sync Worker" cmd /k "cd /d "%~dp0backend" && php artisan schedule:work"
start "Zyra POS - Angular 19 Frontend (Port 4200)" cmd /k "set NODE_OPTIONS=--max-old-space-size=%NODE_MEM_MB% && cd /d "%~dp0frontend" && npm start"

echo.
echo ========================================================================
echo   ZYRA POS DEPLOYED AND RUNNING!
echo   System Profile : %SYSTEM_TIER% (%OS_ARCH%, Win %OS_MAJOR%.%OS_BUILD%, %RAM_GB%GB RAM)
echo   Network Mode   : Online=%HAS_INTERNET%
echo   Frontend       : http://localhost:4200
echo   Laravel API    : http://127.0.0.1:8000/api/v1
echo   Client DB      : MySQL (%MYSQL_HOST%:%MYSQL_PORT%/%MYSQL_DB%) [Ready=%MYSQL_READY%]
echo   Central DB     : PostgreSQL (%PG_HOST%:%PG_PORT%/%PG_DB%) [Ready=%PG_READY%]
echo   Demo Account   : owner@zyrapos.local / password123 (PIN: 1234)
echo ========================================================================
echo.
echo Opening http://localhost:4200 in 8 seconds...
timeout /t 8 /nobreak >nul
start http://localhost:4200
endlocal
goto :eof

:: ========================================================================
:: HELPER SUBROUTINES
:: ========================================================================
:detect_binaries
set "PHP_BIN="
set "MYSQL_BIN="
set "MYSQLD_BIN="
set "PSQL_BIN="

for %%P in (php.exe) do if not "%%~$PATH:P"=="" set "PHP_BIN=%%~$PATH:P"
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" (set "PHP_BIN=C:\xampp\php\php.exe" & set "PATH=C:\xampp\php;%PATH%")
if not defined PHP_BIN if exist "D:\xampp\php\php.exe" (set "PHP_BIN=D:\xampp\php\php.exe" & set "PATH=D:\xampp\php;%PATH%")

for %%M in (mysql.exe) do if not "%%~$PATH:M"=="" set "MYSQL_BIN=%%~$PATH:M"
if not defined MYSQL_BIN if exist "C:\xampp\mysql\bin\mysql.exe" (set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe" & set "MYSQLD_BIN=C:\xampp\mysql\bin\mysqld.exe" & set "PATH=C:\xampp\mysql\bin;%PATH%")
if not defined MYSQL_BIN if exist "D:\xampp\mysql\bin\mysql.exe" (set "MYSQL_BIN=D:\xampp\mysql\bin\mysql.exe" & set "MYSQLD_BIN=D:\xampp\mysql\bin\mysqld.exe" & set "PATH=D:\xampp\mysql\bin;%PATH%")
if not defined MYSQL_BIN (
    for /d %%D in ("C:\Program Files\MySQL\MySQL Server *" "C:\Program Files\MariaDB *") do (
        if exist "%%~fD\bin\mysql.exe" (set "MYSQL_BIN=%%~fD\bin\mysql.exe" & set "PATH=%%~fD\bin;%PATH%")
    )
)

for %%G in (psql.exe) do if not "%%~$PATH:G"=="" set "PSQL_BIN=%%~$PATH:G"
if not defined PSQL_BIN (
    for /d %%D in ("C:\Program Files\PostgreSQL\*" "D:\Program Files\PostgreSQL\*") do (
        if exist "%%~fD\bin\psql.exe" (set "PSQL_BIN=%%~fD\bin\psql.exe" & set "PATH=%%~fD\bin;%PATH%")
    )
)
goto :eof

:refresh_path
for /f "usebackq delims=" %%P in (`powershell -NoProfile -Command "$m=[Environment]::GetEnvironmentVariable('Path','Machine'); $u=[Environment]::GetEnvironmentVariable('Path','User'); Write-Output ($m + ';' + $u)" 2^>nul`) do (
    set "PATH=%%P"
)
goto :eof
