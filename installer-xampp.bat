@echo off
chcp 65001 >nul
setlocal
rem ==================================================================
rem  SYNKRA - installation de la base sur XAMPP (usage LOCAL seulement)
rem  Double-cliquez sur ce fichier. MySQL doit etre demarre dans XAMPP.
rem  Il cree la base synkra_v3, importe les tables + les exemples,
rem  puis met DB_NAME=synkra_v3 dans le fichier .env.
rem  Ne touche pas a vos autres bases.
rem ==================================================================
cd /d "%~dp0"
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
set "DB=synkra_v3"

if not exist "%MYSQL%" (
  echo [ERREUR] mysql.exe introuvable dans C:\xampp\mysql\bin
  goto fin
)
if not exist ".env" copy /y ".env.example" ".env" >nul

"%MYSQL%" -uroot -e "SELECT 1" >nul 2>&1
if errorlevel 1 (
  echo [ERREUR] MySQL ne repond pas. Cliquez sur Start a cote de MySQL dans XAMPP, puis relancez ce fichier.
  goto fin
)

"%MYSQL%" -uroot -e "USE %DB%" >nul 2>&1
if not errorlevel 1 (
  echo La base %DB% existe deja : rien n'est reimporte.
  goto env
)

echo Creation de la base %DB% ...
"%MYSQL%" -uroot -e "CREATE DATABASE %DB% CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" || goto erreur
for %%F in (install.sql services_extension.sql demo_data.sql demo_services.sql) do (
  echo Import de %%F ...
  "%MYSQL%" -uroot --default-character-set=utf8mb4 %DB% < "database\%%F" || goto erreur
)

:env
powershell -NoProfile -Command "$p='.env'; $c=Get-Content $p; if ($c -match '^DB_NAME=') { $c=$c -replace '^DB_NAME=.*','DB_NAME=%DB%' } else { $c+='DB_NAME=%DB%' }; Set-Content -Path $p -Value $c -Encoding ASCII"
echo.
echo [OK] Termine. La base %DB% est prete et le fichier .env utilise DB_NAME=%DB%.
echo      Ouvrez http://localhost/syynkra/login.php et creez votre compte.
echo      Comptes d'exemple : client@synkra.test / SynkraDemo2026 (local seulement).
goto fin

:erreur
echo.
echo [ERREUR] L'import a echoue (voir le message ci-dessus).
echo          Supprimez la base %DB% dans phpMyAdmin, puis relancez ce fichier.

:fin
echo.
pause
