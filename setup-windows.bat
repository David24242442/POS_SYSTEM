@echo off
echo ====================================================================
echo   ZYRA POS - Windows Native Setup (No Docker Required!)
echo   Angular 19 + Laravel 11 + MySQL 8 (Client) + PostgreSQL 16 (HQ)
echo ====================================================================
echo.

echo [1/4] Checking prerequisites (PHP, Composer, Node.js, npm)...
where php >nul 2>&1 || (echo ERROR: PHP 8.3+ not found. Install XAMPP/Laragon or PHP 8.3+ & pause & exit /b 1)
where composer >nul 2>&1 || (echo ERROR: Composer not found. Install from https://getcomposer.org & pause & exit /b 1)
where node >nul 2>&1 || (echo ERROR: Node.js 20+ not found. Install from https://nodejs.org & pause & exit /b 1)

echo [2/4] Setting up Laravel 11 backend...
cd backend
if not exist .env copy .env.example .env
call composer install --no-interaction --prefer-dist
call php artisan key:generate
echo.
echo IMPORTANT: Make sure MySQL (zyra_pos_client) and PostgreSQL (zyra_pos_central)
echo are running and credentials match backend\.env before migrating.
echo Running dual-database migrations + demo seeder...
call php artisan pos:migrate --seed
cd ..

echo [3/4] Installing Angular 19 frontend dependencies...
cd frontend
call npm install
cd ..

echo.
echo [4/4] Setup complete! Run start-windows.bat to launch Laravel + Angular.
pause
