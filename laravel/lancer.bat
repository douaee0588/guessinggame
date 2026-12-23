@echo off
rem  SYNKRA : ouvre le site. Apache et MySQL doivent etre demarres dans XAMPP.
cd /d "%~dp0"
if not exist ".env" (
  echo Lancez d'abord installer.bat
  pause
  exit /b 1
)
if /i "%~dp0"=="C:\xampp\htdocs\syynkra\" goto ouvrir
echo [ERREUR] Ce dossier doit etre ici : C:\xampp\htdocs\syynkra
echo          Il est actuellement ici : %~dp0
pause
exit /b 1

:ouvrir
start "" "http://localhost/syynkra/"
