@echo off
echo ====================================================================
echo   Starting Zyra POS (Laravel 11 API + Sync Worker + Angular 19)
echo ====================================================================

start "Zyra POS - Laravel API (Port 8000)" cmd /k "cd /d %~dp0backend && php artisan serve --host=127.0.0.1 --port=8000"
start "Zyra POS - MySQL->PostgreSQL Sync Worker" cmd /k "cd /d %~dp0backend && php artisan schedule:work"
start "Zyra POS - Angular 19 Frontend (Port 4200)" cmd /k "cd /d %~dp0frontend && npm start"

echo.
echo Opening http://localhost:4200 in 5 seconds...
timeout /t 5 /nobreak >nul
start http://localhost:4200
