@echo off
setlocal EnableExtensions
title ADOM ERP ^& POS - Smart One-Click Windows Deployer

cd /d "%~dp0"

set "FORCE_RECONFIG=0"
set "UNATTENDED=0"
for %%A in (%*) do (
    if /I "%%~A"=="--reconfigure" set "FORCE_RECONFIG=1"
    if /I "%%~A"=="--unattended"  set "UNATTENDED=1"
    if /I "%%~A"=="-y"            set "UNATTENDED=1"
)

echo ============================================================================
echo    #####   ######    #####   ##   ##        #######  ######   ######
echo   ##   ##  ##   ##  ##   ##  ### ###        ##       ##   ##  ##   ##
echo   #######  ##   ##  ##   ##  ## # ##        #####    ######   ######
echo   ##   ##  ##   ##  ##   ##  ##   ##        ##       ##   ##  ##
echo   ##   ##  ######    #####   ##   ##        #######  ##   ##  ##
echo ============================================================================
echo   ADOM ERP + POS SYSTEMS - SMART ONE-CLICK WINDOWS DEPLOYMENT
echo   Deploy Path : %CD%
echo ============================================================================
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
    echo   [FALLBACK] Older or low-spec system detected ^(%OS_ARCH%, Win %OS_MAJOR%.%OS_BUILD%, %RAM_GB%GB RAM^)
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
            git fetch origin >nul 2>&1
            git pull --ff-only >nul 2>&1
            if errorlevel 1 (
                echo   [SKIPPED] Local app already up-to-date or has local edits.
            ) else (
                echo   [OK] Pulled latest ADOM ERP + POS release from GitHub!
            )
        )
    )
) else (
    echo   [OFFLINE] No internet detected - using local files and offline caches.
)
echo.

:: ========================================================================
:: 3. DETECT EXISTING TOOLS, SKIP INSTALLED, AUTO-INSTALL MISSING, ADD TO PATH
:: ========================================================================
echo [3/9] Checking required runtimes and databases...
call :detect_binaries

set "HAS_WINGET=0"
where winget >nul 2>&1
if not errorlevel 1 set "HAS_WINGET=1"

:: --- Node.js ---
if defined NODE_BIN (
    echo   ========================================================================
    echo   [SKIPPED] NODE.JS ALREADY INSTALLED - SKIPPING DOWNLOAD
    echo   ========================================================================
) else if "%HAS_INTERNET%"=="1" (
    echo   [INSTALL] Installing Node.js ^(%TARGET_NODE_WINGET%^)...
    if "%HAS_WINGET%"=="1" (
        winget install -e --id %TARGET_NODE_WINGET% --accept-package-agreements --accept-source-agreements --silent
    ) else (
        powershell -NoProfile -Command "Invoke-WebRequest -Uri '%TARGET_NODE_URL%' -OutFile '%TEMP%\zyra-node.msi'"
        if exist "%TEMP%\zyra-node.msi" msiexec /i "%TEMP%\zyra-node.msi" /qn /norestart
    )
    call :refresh_path
    call :detect_binaries
)

:: --- PHP ---
if defined PHP_BIN (
    echo   ========================================================================
    echo   [SKIPPED] PHP ALREADY INSTALLED - SKIPPING DOWNLOAD
    echo   ========================================================================
) else if "%HAS_INTERNET%"=="1" (
    echo   [INSTALL] Installing PHP ^(%TARGET_PHP_WINGET%^)...
    if "%HAS_WINGET%"=="1" (
        winget install -e --id %TARGET_PHP_WINGET% --accept-package-agreements --accept-source-agreements --silent
        if errorlevel 1 winget install -e --id ApacheFriends.Xampp.8.2 --accept-package-agreements --accept-source-agreements --silent
    )
    call :refresh_path
    call :detect_binaries
)

:: --- Composer ---
if defined COMPOSER_READY (
    echo   ========================================================================
    echo   [SKIPPED] COMPOSER ALREADY EXISTS - SKIPPING DOWNLOAD
    echo   ========================================================================
) else if "%HAS_INTERNET%"=="1" (
    echo   [INSTALL] Installing Composer...
    if "%HAS_WINGET%"=="1" (
        winget install -e --id Composer.Composer --accept-package-agreements --accept-source-agreements --silent
    )
    call :refresh_path
    call :detect_binaries
    if not defined COMPOSER_READY if defined PHP_BIN (
        echo   [FALLBACK] Downloading composer.phar into backend\...
        powershell -NoProfile -Command "Invoke-WebRequest -Uri 'https://getcomposer.org/composer-stable.phar' -OutFile '%CD%\backend\composer.phar'"
        call :detect_binaries
    )
)

:: --- MySQL ---
if defined MYSQL_BIN (
    echo   ========================================================================
    echo   [SKIPPED] MYSQL CLIENT DB ALREADY INSTALLED - SKIPPING DOWNLOAD
    echo   ========================================================================
) else if "%HAS_INTERNET%"=="1" (
    echo   [INSTALL] Installing MySQL ^(%TARGET_MYSQL_WINGET%^)...
    if "%HAS_WINGET%"=="1" (
        winget install -e --id %TARGET_MYSQL_WINGET% --accept-package-agreements --accept-source-agreements --silent
        if errorlevel 1 winget install -e --id MariaDB.Server --accept-package-agreements --accept-source-agreements --silent
    )
    call :refresh_path
    call :detect_binaries
)

:: --- PostgreSQL ---
if defined PSQL_BIN (
    echo   ========================================================================
    echo   [SKIPPED] POSTGRESQL CENTRAL DB ALREADY INSTALLED - SKIPPING DOWNLOAD
    echo   ========================================================================
) else if "%HAS_INTERNET%"=="1" (
    echo   [INSTALL] Installing PostgreSQL ^(%TARGET_PG_WINGET%^)...
    if "%HAS_WINGET%"=="1" (
        winget install -e --id %TARGET_PG_WINGET% --accept-package-agreements --accept-source-agreements --silent
        if errorlevel 1 winget install -e --id PostgreSQL.PostgreSQL.14 --accept-package-agreements --accept-source-agreements --silent
    )
    call :refresh_path
    call :detect_binaries
)

if not defined PHP_BIN (
    echo   [ERROR] PHP 8.2+ is required. Connect to internet or install XAMPP/PHP first.
    pause
    exit /b 1
)
if not defined NODE_BIN (
    echo   [ERROR] Node.js is required. Connect to internet or install Node.js 20+ first.
    pause
    exit /b 1
)

:: Persist ALL detected tool directories into Windows User PATH permanently (no 1024-char setx truncation!)
echo   Persisting PHP, Node, MySQL, PostgreSQL, and Composer into System User PATH...
powershell -NoProfile -Command "$dirs = @(); foreach ($b in @('%PHP_BIN%','%NODE_BIN%','%MYSQL_BIN%','%PSQL_BIN%')) { if ($b -and (Test-Path $b)) { $dirs += (Split-Path -Parent $b) } }; $dirs += '%CD%\backend'; $cur = [Environment]::GetEnvironmentVariable('Path','User'); if (-not $cur) { $cur = '' }; $parts = $cur -split ';' | Where-Object { $_ -ne '' }; $added = @(); foreach ($d in ($dirs | Select-Object -Unique)) { if ($parts -notcontains $d) { $parts += $d; $added += $d } }; if ($added.Count -gt 0) { [Environment]::SetEnvironmentVariable('Path', ($parts -join ';'), 'User'); Write-Output ('  [OK] Added to permanent User PATH: ' + ($added -join ', ')); } else { Write-Output '  [SKIPPED] All required system tools are already in User PATH.'; }"

:: Auto-enable PHP extensions safely and deduplicate any double-loaded extensions (prevents mysqli/openssl warnings)
powershell -NoProfile -Command "$php='%PHP_BIN%'; $line = (& $php --ini 2>$null | Select-String 'Loaded Configuration File:'); $ini = if ($line) { ($line.ToString() -split 'File:\s*', 2)[1].Trim() } else { '' }; if (-not ($ini -and (Test-Path $ini))) { $cand = Join-Path (Split-Path $php) 'php.ini'; if (Test-Path $cand) { $ini = $cand } }; if ($ini -and (Test-Path $ini)) { $lines = Get-Content $ini; $seen = @{}; $dedup = 0; $clean = foreach ($l in $lines) { if ($l -match '^\s*extension\s*=\s*(php_)?([a-zA-Z0-9_]+)(\.dll)?\s*$') { $k = $Matches[2].ToLower(); if ($seen.ContainsKey($k)) { $dedup++; ';' + $l } else { $seen[$k] = $true; $l } } else { $l } }; $c = ($clean -join \"`r`n\") + \"`r`n\"; $changed = 0; foreach ($ext in @('pdo_mysql','mysqli','pdo_pgsql','pgsql','mbstring','openssl','fileinfo','zip','intl','gd','curl')) { if (-not $seen.ContainsKey($ext)) { $next = [regex]::Replace($c, '(?m)^;\s*extension\s*=\s*' + $ext + '\b', 'extension=' + $ext, 1); if ($next -ne $c) { $c = $next; $changed++ } } }; if ($changed -gt 0 -or $dedup -gt 0) { Set-Content -Path $ini -Value $c -Encoding ASCII; Write-Output ('  [OK] Updated ' + $ini + ' (enabled=' + $changed + ', deduplicated=' + $dedup + ')'); } else { Write-Output ('  [SKIPPED] All required PHP extensions already enabled cleanly in ' + $ini); } }"
echo.

:: ========================================================================
:: 4. CONFIGURATION (AUTO-SKIP IF backend\.env ALREADY EXISTS!)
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

if exist "backend\.env" if "%FORCE_RECONFIG%"=="0" (
    echo [4/9] ====================================================================
    echo       [SKIPPED] CONFIGURATION ALREADY EXISTS ^(backend\.env^)
    echo       Loading saved database and branch settings automatically...
    echo       ^(Run "deploy-windows.bat --reconfigure" to change settings^)
    echo       ====================================================================
    for /f "usebackq tokens=1,* delims==" %%A in ("backend\.env") do (
        if /I "%%A"=="DB_CLIENT_HOST"     set "MYSQL_HOST=%%B"
        if /I "%%A"=="DB_CLIENT_PORT"     set "MYSQL_PORT=%%B"
        if /I "%%A"=="DB_CLIENT_DATABASE" set "MYSQL_DB=%%B"
        if /I "%%A"=="DB_CLIENT_USERNAME" set "MYSQL_USER=%%B"
        if /I "%%A"=="DB_CLIENT_PASSWORD" set "MYSQL_PASS=%%B"
        if /I "%%A"=="DB_CENTRAL_HOST"    set "PG_HOST=%%B"
        if /I "%%A"=="DB_CENTRAL_PORT"    set "PG_PORT=%%B"
        if /I "%%A"=="DB_CENTRAL_DATABASE" set "PG_DB=%%B"
        if /I "%%A"=="DB_CENTRAL_USERNAME" set "PG_USER=%%B"
        if /I "%%A"=="DB_CENTRAL_PASSWORD" set "PG_PASS=%%B"
        if /I "%%A"=="POS_BRANCH_CODE"    set "BRANCH_CODE=%%B"
        if /I "%%A"=="POS_VERTICAL"       set "VERTICAL=%%B"
    )
    set "ENV_EXISTS=1"
    goto :after_config
)

set "ENV_EXISTS=0"
if "%UNATTENDED%"=="1" goto :after_config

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

:after_config

:: ========================================================================
:: 5. AUTO-START MYSQL AND POSTGRESQL SERVICES
:: ========================================================================
echo [5/9] Checking MySQL and PostgreSQL services...

netstat -ano | findstr ":%MYSQL_PORT% " | findstr "LISTENING" >nul 2>&1
if not errorlevel 1 (
    echo   [SKIPPED] MySQL already listening on port %MYSQL_PORT%.
) else (
    for %%S in (MySQL80 MySQL84 MySQL MariaDB mysql) do net start %%S >nul 2>&1
    netstat -ano | findstr ":%MYSQL_PORT% " | findstr "LISTENING" >nul 2>&1
    if errorlevel 1 (
        echo   Starting MySQL daemon in background...
        powershell -NoProfile -Command "$cands = @(@('%MYSQLD_BIN%', 'C:\xampp\mysql\bin\mysqld.exe', 'D:\xampp\mysql\bin\mysqld.exe', 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqld.exe', 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe') | Where-Object { $_ -and (Test-Path $_) }); if ($cands.Count -gt 0) { $exe = [string]$cands[0]; $dir = Split-Path -Parent $exe; $ini = Join-Path $dir 'my.ini'; $argList = if (Test-Path $ini) { @('--defaults-file=' + $ini, '--standalone') } else { @('--standalone') }; Start-Process -FilePath $exe -ArgumentList $argList -WorkingDirectory $dir -WindowStyle Minimized; $ok = $false; for ($i=0; $i -lt 15; $i++) { Start-Sleep -Milliseconds 700; try { $c = New-Object System.Net.Sockets.TcpClient('127.0.0.1', %MYSQL_PORT%); $c.Close(); $ok = $true; break } catch {} }; if ($ok) { Write-Output ('  [OK] MySQL daemon started (' + $exe + ') on port %MYSQL_PORT%.') } else { Write-Output '  [WARN] MySQL started but port %MYSQL_PORT% not ready yet.' } } else { Write-Output '  [WARN] mysqld.exe not found - start MySQL manually in XAMPP Control Panel.' }"
    )
)

netstat -ano | findstr ":%PG_PORT% " | findstr "LISTENING" >nul 2>&1
if not errorlevel 1 (
    echo   [SKIPPED] PostgreSQL already listening on port %PG_PORT%.
) else (
    for %%V in (18 17 16 15 14 13) do net start postgresql-x64-%%V >nul 2>&1
)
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
        echo   [WARN] Could not connect to MySQL ^(%MYSQL_HOST%:%MYSQL_PORT%^). Check credentials.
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
            echo   [WARN] PostgreSQL auth/connection failed on %PG_HOST%:%PG_PORT% ^(run with --reconfigure to update password^).
        )
    ) else (
        set "PG_READY=1"
        echo   [SKIPPED] PostgreSQL central database '%PG_DB%' already exists.
    )
    set "PGPASSWORD="
)
echo.

:: ========================================================================
:: 7. WRITE backend\.env ONLY IF MISSING OR --reconfigure WAS PASSED
:: ========================================================================
if "%ENV_EXISTS%"=="1" (
    echo [7/9] [SKIPPED] Keeping existing backend\.env file.
) else (
    echo [7/9] Generating backend\.env...
    set "EXISTING_KEY="
    if exist "backend\.env" (
        for /f "tokens=1,* delims==" %%A in ('findstr /B "APP_KEY=base64:" "backend\.env" 2^>nul') do set "EXISTING_KEY=%%B"
    )
    (
        echo APP_NAME="ADOM ERP"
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
    echo   [OK] backend\.env created.
)
echo.

:: ========================================================================
:: 8. INSTALL DEPENDENCIES (SKIP IF EXIST) AND RUN MIGRATIONS
:: ========================================================================
echo [8/9] Checking dependencies and database migrations...

pushd backend
if not exist "bootstrap\cache" mkdir "bootstrap\cache"
if not exist "storage\framework\cache\data" mkdir "storage\framework\cache\data"
if not exist "storage\framework\sessions" mkdir "storage\framework\sessions"
if not exist "storage\framework\views" mkdir "storage\framework\views"
if not exist "storage\logs" mkdir "storage\logs"

if exist "vendor\autoload.php" (
    echo   ========================================================================
    echo   [SKIPPED] LARAVEL VENDOR PACKAGES ALREADY INSTALLED - SKIPPING COMPOSER
    echo   ========================================================================
) else if "%HAS_INTERNET%"=="1" (
    echo   Installing Laravel 12 backend packages via Composer...
    where composer >nul 2>&1
    if not errorlevel 1 (
        call composer install --no-interaction --prefer-dist
    ) else if exist "composer.phar" (
        call "%PHP_BIN%" composer.phar install --no-interaction --prefer-dist
    )
) else (
    echo   [WARN] Offline mode and backend\vendor missing.
)

if exist "vendor\autoload.php" (
    findstr /B "APP_KEY=base64:" ".env" >nul 2>&1
    if errorlevel 1 call "%PHP_BIN%" artisan key:generate --force

    if "%MYSQL_READY%"=="1" if "%PG_READY%"=="1" (
        echo   Running dual-database migrations ^(MySQL Client + PostgreSQL Central^)...
        call "%PHP_BIN%" artisan config:clear >nul 2>&1
        call "%PHP_BIN%" artisan pos:migrate --seed
        call "%PHP_BIN%" artisan pos:seed-10k --count=10000
    ) else if "%MYSQL_READY%"=="1" (
        echo   [FALLBACK] Central PostgreSQL not reachable - migrating local MySQL Client only...
        call "%PHP_BIN%" artisan config:clear >nul 2>&1
        call "%PHP_BIN%" artisan migrate --database=mysql_client --path=database/migrations/client --force
        call "%PHP_BIN%" artisan db:seed --force
        call "%PHP_BIN%" artisan pos:seed-10k --count=10000
    )
)
popd

pushd frontend
set "FRONTEND_DEPS_OK=0"
if exist "node_modules\@angular\cli" if exist "node_modules\tailwindcss" set "FRONTEND_DEPS_OK=1"
if "%FRONTEND_DEPS_OK%"=="1" (
    echo   ========================================================================
    echo   [SKIPPED] ANGULAR + TAILWIND NODE_MODULES ALREADY INSTALLED - SKIPPING NPM
    echo   ========================================================================
) else if "%HAS_INTERNET%"=="1" (
    echo   Installing Angular 19 + Tailwind CSS dependencies via npm...
    set "NODE_OPTIONS=--max-old-space-size=%NODE_MEM_MB%"
    set "NG_CLI_ANALYTICS=false"
    call npm install --no-audit --no-fund
    if errorlevel 1 (
        echo   [FALLBACK] Retrying npm install with --legacy-peer-deps...
        call npm install --legacy-peer-deps --no-audit --no-fund
    )
)
popd
echo.

:: ========================================================================
:: 9. COLLECT DEPLOYED VERSIONS, PRINT BIG VERSION BANNER AND LAUNCH!
:: ========================================================================
echo [9/9] Collecting deployed versions and launching ADOM ERP + POS...

set "APP_VER=v1.0.0"
for /f "delims=" %%V in ('git rev-parse --short HEAD 2^>nul') do set "APP_VER=v1.0.0 (commit %%V)"
set "PHP_VER=unknown"
for /f "delims=" %%V in ('powershell -NoProfile -Command "(& '%PHP_BIN%' -r 'echo PHP_VERSION;' 2>$null)"') do set "PHP_VER=%%V"
set "NODE_VER=unknown"
for /f "delims=" %%V in ('powershell -NoProfile -Command "(& '%NODE_BIN%' -v 2>$null)"') do set "NODE_VER=%%V"
set "LARAVEL_VER=Laravel 12"
if exist "backend\vendor\autoload.php" (
    for /f "delims=" %%V in ('powershell -NoProfile -Command "(& '%PHP_BIN%' 'backend\artisan' --version 2>$null | Select-String 'Laravel' | Select-Object -First 1).ToString().Trim()"') do set "LARAVEL_VER=%%V"
)
set "MYSQL_VER=not-detected"
if defined MYSQL_BIN for /f "delims=" %%V in ('powershell -NoProfile -Command "(& '%MYSQL_BIN%' --version 2>$null | Select-Object -First 1)"') do set "MYSQL_VER=%%V"
set "PG_VER=not-detected"
if defined PSQL_BIN for /f "delims=" %%V in ('powershell -NoProfile -Command "(& '%PSQL_BIN%' --version 2>$null | Select-Object -First 1)"') do set "PG_VER=%%V"

:: Free ports 8000 (Laravel) and 4200 (Angular) if an older instance is still running
powershell -NoProfile -Command "foreach ($port in @(8000, 4200)) { $conns = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue; foreach ($c in $conns) { Stop-Process -Id $c.OwningProcess -Force -ErrorAction SilentlyContinue } }" >nul 2>&1

start "ADOM ERP - Backend API (Port 8000)" cmd /k "cd /d "%~dp0backend" && php artisan serve --host=127.0.0.1 --port=8000"
start "ADOM ERP - Sync Worker" cmd /k "cd /d "%~dp0backend" && php artisan schedule:work"
start "ADOM ERP - Frontend (Port 4200)" cmd /k "set NG_CLI_ANALYTICS=false && set NODE_OPTIONS=--max-old-space-size=%NODE_MEM_MB% && cd /d "%~dp0frontend" && npm start"

echo.
echo ############################################################################
echo ##                                                                        ##
echo ##              ADOM ERP + POS - DEPLOYMENT VERSION SUMMARY               ##
echo ##                                                                        ##
echo ############################################################################
echo   APP VERSION      : %APP_VER%
echo   FRONTEND         : Angular 19 (Node %NODE_VER%)
echo   BACKEND          : %LARAVEL_VER% (PHP %PHP_VER%)
echo   CLIENT DATABASE  : %MYSQL_VER%
echo   CENTRAL DATABASE : %PG_VER%
echo   SYSTEM PROFILE   : %SYSTEM_TIER% (%OS_ARCH%, Win %OS_MAJOR%.%OS_BUILD%, %RAM_GB%GB RAM)
echo   DEPLOY PATH      : %CD%
echo   PATH STATUS      : All required binaries persisted in Windows User PATH
echo ############################################################################
echo   Frontend URL     : http://localhost:4200
echo   Backend API URL  : http://127.0.0.1:8000/api/v1
echo   Admin Login      : Davidadom / Davidadom@2424 (PIN: 1234)
echo ############################################################################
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
set "NODE_BIN="
set "COMPOSER_READY="
set "MYSQL_BIN="
set "MYSQLD_BIN="
set "PSQL_BIN="

for %%P in (php.exe) do if not "%%~$PATH:P"=="" set "PHP_BIN=%%~$PATH:P"
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" (set "PHP_BIN=C:\xampp\php\php.exe" & set "PATH=C:\xampp\php;%PATH%")
if not defined PHP_BIN if exist "D:\xampp\php\php.exe" (set "PHP_BIN=D:\xampp\php\php.exe" & set "PATH=D:\xampp\php;%PATH%")

for %%N in (node.exe) do if not "%%~$PATH:N"=="" set "NODE_BIN=%%~$PATH:N"
if not defined NODE_BIN if exist "C:\Program Files\nodejs\node.exe" (set "NODE_BIN=C:\Program Files\nodejs\node.exe" & set "PATH=C:\Program Files\nodejs;%PATH%")

where composer >nul 2>&1
if not errorlevel 1 set "COMPOSER_READY=1"
if exist "backend\composer.phar" set "COMPOSER_READY=1"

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
