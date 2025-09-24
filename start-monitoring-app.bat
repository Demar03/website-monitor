@echo off
echo 🚀 Starting Website Monitoring Application...
echo ========================================
echo.
cd /d "%~dp0"
echo 🌐 Starting Laravel server on http://127.0.0.1:8000
start "Laravel Server" cmd /k "php artisan serve --host=127.0.0.1 --port=8000"
timeout /t 3 /nobreak > nul
echo ⏰ Starting website monitoring scheduler...
start "Scheduler" cmd /k "php artisan schedule:work"
timeout /t 2 /nobreak > nul
echo 📧 Starting email queue workers...
start "Queue Workers" cmd /k "php artisan queue:work --tries=3"
echo.
echo ✅ All services started successfully!
echo 🌐 Access your dashboard: http://127.0.0.1:8000
echo 📊 Monitor logs in storage\logs\laravel.log
echo.
echo Press any key to open dashboard in browser...
pause > nul
start http://127.0.0.1:8000
