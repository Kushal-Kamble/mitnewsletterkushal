@echo off
REM ====== Newsletter Cron Test ======
REM PHP ka path set kar (xampp ya wamp ka php.exe)
set PHP_PATH=C:\xampp\php\php.exe

REM Project ka path set kar
set SCRIPT_PATH=C:\xampp\htdocs\newsletter-project-vishal\admin\cron_newsletter.php

echo Running Newsletter Cron...
"%PHP_PATH%" -f "%SCRIPT_PATH%"
echo.
pause
