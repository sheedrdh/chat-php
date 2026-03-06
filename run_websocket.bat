@echo off
cd /d %~dp0
rem Utiliser le php fourni avec XAMPP
C:\xampp\php\php.exe -d display_errors=1 -f php\chat_server.php
pause
