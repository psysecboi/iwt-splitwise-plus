@echo off
echo ================================================
echo Splitwise Plus - Database Setup Script
echo ================================================
echo.

echo Step 1: Creating database...
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS splitwise_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if %errorlevel% neq 0 (
    echo ERROR: Could not connect to MySQL. Make sure XAMPP MySQL is running!
    echo Open XAMPP Control Panel and click Start for MySQL.
    pause
    exit /b 1
)

echo Step 2: Importing schema...
C:\xampp\mysql\bin\mysql.exe -u root splitwise_db < database\schema.sql
if %errorlevel% neq 0 (
    echo ERROR: Could not import schema!
    pause
    exit /b 1
)

echo.
echo ================================================
echo SUCCESS! Database created successfully!
echo ================================================
echo.
echo Now testing the connection...
C:\xampp\php\php.exe test_db.php
echo.
echo ================================================
echo Setup complete! You can now access the app at:
echo http://localhost/splitwise-plus/
echo ================================================
pause
