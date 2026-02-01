@echo off
REM Docker Run Script for Windows
REM Complete guide for running the application

echo ========================================
echo Web GPT - Docker Setup
echo ========================================
echo.

REM Check if Docker is running
echo [1/6] Checking Docker...
docker info >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Docker is not running!
    echo Please start Docker Desktop and try again.
    pause
    exit /b 1
)
echo [OK] Docker is running
echo.

REM Check if containers are already running
echo [2/6] Checking existing containers...
docker-compose ps | findstr "Up" >nul
if not errorlevel 1 (
    echo [INFO] Containers are already running
    echo.
    echo Current status:
    docker-compose ps
    echo.
    choice /C YN /M "Do you want to restart containers"
    if errorlevel 2 goto :end
    echo.
    echo Stopping existing containers...
    docker-compose down
    echo.
)

REM Build and start containers
echo [3/6] Building and starting containers...
docker-compose up -d --build
if errorlevel 1 (
    echo [ERROR] Failed to start containers
    pause
    exit /b 1
)
echo [OK] Containers started
echo.

REM Wait for database
echo [4/6] Waiting for database to initialize...
echo This may take 30-60 seconds...
timeout /t 5 /nobreak >nul

REM Check database status
echo Checking database status...
:check_db
docker-compose exec -T db mysqladmin ping -h localhost -u root -proot_password >nul 2>&1
if errorlevel 1 (
    echo Still waiting for database...
    timeout /t 5 /nobreak >nul
    goto check_db
)
echo [OK] Database is ready
echo.

REM Show status
echo [5/6] Container Status:
docker-compose ps
echo.

REM Show access information
echo [6/6] Access Information:
echo ========================================
echo Web Application: http://localhost:8080
echo phpMyAdmin:      http://localhost:8081
echo.
echo Database Credentials:
echo   Host: localhost:3306
echo   Database: chatgpt_webapp
echo   Root User: root
echo   Root Password: root_password
echo   App User: chatgpt_user
echo   App Password: chatgpt_password
echo ========================================
echo.

REM Open browser
echo Opening browser...
timeout /t 2 /nobreak >nul
start http://localhost:8080
echo.

REM Show useful commands
echo Useful Commands:
echo   View logs:        docker-compose logs -f
echo   Stop containers:  docker-compose down
echo   Restart:          docker-compose restart
echo   Database CLI:     docker-compose exec db mysql -u root -proot_password chatgpt_webapp
echo.

:end
echo Setup complete!
pause
