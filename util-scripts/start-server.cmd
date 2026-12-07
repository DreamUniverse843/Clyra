@echo off
setlocal
php "%~dp0dev.php" serve %*
exit /b %errorlevel%
