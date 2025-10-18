@echo off
echo Starting Lotificaciones API Server on port 9000...
echo.
echo API will be available at: http://localhost:9000/api
echo Press Ctrl+C to stop the server
echo.
cd /d "%~dp0public"
php -S localhost:9000
pause
