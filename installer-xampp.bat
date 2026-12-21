@echo off
chcp 65001 >nul
setlocal
rem ==================================================================
rem  SYNKRA - installation de la base sur XAMPP (usage LOCAL seulement)
rem  Double-cliquez sur ce fichier. MySQL doit etre demarre dans XAMPP.
rem  Il utilise le nom de base ecrit a la ligne DB_NAME= du fichier .env
rem  (synkra_v3 si la ligne est vide ou absente), cree cette base si elle
rem  n'existe pas, puis importe les tables + les exemples.
rem  Le fichier .env n'est modifie que si DB_NAME= est vide ou absent.
rem  Ne touche pas a vos autres bases.
rem ==================================================================
cd /d "%~dp0"
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
set "DB="

if not exist "%MYSQL%" (
  echo [ERREUR] mysql.exe introuvable dans C:\xampp\mysql\bin
  goto fin
)
if not exist ".env" copy /y ".env.example" ".env" >nul

for /f "usebackq tokens=1,* delims==" %%A in (`findstr /b /c:"DB_NAME=" ".env"`) do set "DB=%%B"
for /f "tokens=* delims= " %%A in ("%DB%") do set "DB=%%A"
set "ECRIRE_ENV=0"
if "%DB%"=="" (
  set "DB=synkra_v3"
  set "ECRIRE_ENV=1"
)
echo %DB%| findstr /r /x "[A-Za-z0-9_]*" >nul
if errorlevel 1 (
  echo [ERREUR] Le nom de base "%DB%" du fichier .env n'est pas valide : lettres, chiffres et _ seulement.
  goto fin
)

"%MYSQL%" -uroot -e "SELECT 1" >nul 2>&1
if errorlevel 1 (
  echo [ERREUR] MySQL ne repond pas. Cliquez sur Start a cote de MySQL dans XAMPP, puis relancez ce fichier.
  goto fin
)

echo Base %DB% (creee si absente, completee si elle existe deja) ...
"%MYSQL%" -uroot -e "CREATE DATABASE IF NOT EXISTS `%DB%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" || goto erreur
for %%F in (install.sql services_extension.sql demo_data.sql demo_services.sql) do (
  echo Import de %%F ...
  "%MYSQL%" -uroot --default-character-set=utf8mb4 %DB% < "database\%%F" || goto erreur
)

if "%ECRIRE_ENV%"=="1" (
  powershell -NoProfile -Command "$p=Join-Path (Get-Location) '.env'; $c=[IO.File]::ReadAllLines($p); if ($c -match '^DB_NAME=') { $c=$c -replace '^DB_NAME=.*','DB_NAME=%DB%' } else { $c+='DB_NAME=%DB%' }; [IO.File]::WriteAllLines($p, $c)"
)
echo.
echo [OK] Termine. La base %DB% est prete (DB_NAME=%DB% dans le fichier .env).
echo      Ouvrez http://localhost/syynkra/login.php et rechargez la page.
echo      Comptes d'exemple : client@synkra.test / SynkraDemo2026 (local seulement).
goto fin

:erreur
echo.
echo [ERREUR] L'import a echoue (voir le message ci-dessus).
echo          Envoyez une capture de cette fenetre.

:fin
echo.
pause
