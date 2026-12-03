@echo off
REM Lance StageConnect avec le PHP de XAMPP (MySQL doit etre demarre dans XAMPP)
set PHP=C:\xampp\php\php.exe
if not exist .env copy .env.example .env
"%PHP%" database\install.php
echo.
echo Ouvre http://localhost:8000 dans ton navigateur (Ctrl+C pour arreter)
"%PHP%" -S localhost:8000 -t public
