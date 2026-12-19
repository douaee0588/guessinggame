@echo off
chcp 65001 >nul
rem SYNKRA - test d'envoi d'e-mail avec les reglages du fichier .env (local seulement)
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
set /p "TO=Adresse qui doit recevoir le test : "
"%PHP%" tools\test-mail.php "%TO%"
echo.
pause
