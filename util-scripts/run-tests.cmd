@echo off
setlocal
php "%~dp0dev.php" test %*
exit /b %errorlevel%
