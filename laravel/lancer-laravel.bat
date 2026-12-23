@echo off
rem  SYNKRA version Laravel : ouvre le site. Gardez cette fenetre ouverte.
cd /d "%~dp0"
if not exist ".env" (
  echo Lancez d'abord installer-laravel.bat
  pause
  exit /b 1
)
echo Site SYNKRA (Laravel) : http://127.0.0.1:8000
echo Pour arreter le site, fermez cette fenetre.
start "" "http://127.0.0.1:8000"
"C:\xampp\php\php.exe" artisan serve --host=127.0.0.1 --port=8000
pause
