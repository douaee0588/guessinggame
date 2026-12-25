@echo off
setlocal
rem  SYNKRA : ouvre le site. MySQL doit etre demarre dans XAMPP.
rem  Avec Apache et le dossier htdocs : http://localhost/syynkra/
rem  Sinon, le site s'ouvre tout seul sur http://127.0.0.1:8000
cd /d "%~dp0"
if exist ".env" goto chercher_php
echo Lancez d'abord installer.bat
goto fin

:chercher_php
call "%~dp0outils\trouver-php.bat"
if defined PHP goto essayer_apache
echo [ERREUR] XAMPP est introuvable. Lancez d'abord installer.bat
goto fin

:essayer_apache
for %%I in ("%~dp0.") do set "NOM=%%~nxI"
"%PHP%" "outils\apache-pret.php" "%NOM%"
if errorlevel 1 goto sans_apache
start "" "http://localhost/%NOM%/"
exit /b 0

:sans_apache
echo Le site s'ouvre ici : http://127.0.0.1:8000
echo Gardez cette fenetre ouverte. Fermez-la pour arreter le site.
start "" "http://127.0.0.1:8000"
"%PHP%" artisan serve --host=127.0.0.1 --port=8000

:fin
echo.
pause
