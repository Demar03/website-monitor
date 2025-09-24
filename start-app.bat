@echo off
title Website Monitoring Application
echo 🚀 Website Monitoring Application
echo ==================================
echo.
cd /d "D:\vscode\web-moniter\website-monitoring"
echo ⏰ Starting scheduler...
start "Scheduler" /MIN cmd /c "php artisan schedule:work"
timeout /t 2 /nobreak > nul
echo 📧 Starting queue workers...
start "Queue" /MIN cmd /c "php artisan queue:work --tries=3"
timeout /t 2 /nobreak > nul
echo 🌐 Starting web server on http://127.0.0.1:8000
echo.
echo ✅ All services started!
echo 🌐 Dashboard: http://127.0.0.1:8000
echo 📊 Press Ctrl+C to stop all services
echo.
php artisan serve --host=127.0.0.1 --port=8000
