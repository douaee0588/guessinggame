@echo off
setlocal
rem ==================================================================
rem  SYNKRA (Laravel) - installation sur XAMPP (usage LOCAL)
rem  Dossier : C:\xampp\htdocs\syynkra
rem  Demarrez Apache et MySQL dans XAMPP, puis double-cliquez ici.
rem  Base : plateforme_saas_v3. Si elle existe deja, vos comptes, vos
rem  entreprises et vos commandes restent : rien n'est efface.
rem ==================================================================
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" (
  echo [ERREUR] PHP introuvable : C:\xampp\php\php.exe
  goto fin
)
if not exist "vendor\autoload.php" (
  echo [ERREUR] Le dossier vendor manque. Extrayez le zip en entier, puis relancez.
  goto fin
)
"%PHP%" -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);"
if errorlevel 1 (
  echo [ERREUR] Il faut PHP 8.2 ou plus recent.
  goto fin
)
"%PHP%" -r "exit(extension_loaded('pdo_mysql') && extension_loaded('mbstring') && extension_loaded('fileinfo') && extension_loaded('openssl') ? 0 : 1);"
if errorlevel 1 (
  echo [ERREUR] Dans C:\xampp\php\php.ini, retirez le ; devant ces lignes, puis relancez :
  echo          extension=pdo_mysql   extension=mbstring   extension=fileinfo   extension=openssl
  goto fin
)

rem Un .env de l'ancien site PHP n'a pas de ligne APP_KEY : il est garde sous un autre nom.
if not exist ".env" goto creer_env
findstr /b /c:"APP_KEY=" ".env" >nul
if not errorlevel 1 goto env_pret
if exist ".env.ancien" goto creer_env
ren ".env" ".env.ancien"
echo Ancien fichier .env garde sous le nom .env.ancien
:creer_env
copy /y ".env.example" ".env" >nul
:env_pret
findstr /b /c:"APP_KEY=base64" ".env" >nul
if errorlevel 1 "%PHP%" artisan key:generate --force || goto erreur

rem Photos envoyees sur l'ancien site : copiees, jamais deplacees ni remplacees.
if exist "..\syynkra-ancien\uploads\boutiques" (
  echo Copie des photos de l'ancien site ...
  robocopy "..\syynkra-ancien\uploads\boutiques" "public\uploads\boutiques" /e /xc /xn /xo /njh /njs /ndl /nfl >nul
)

echo Installation de la base plateforme_saas_v3 ...
"%PHP%" artisan migrate --force --seed || goto erreur

"%PHP%" -r "exit(extension_loaded('gd') ? 0 : 1);"
if errorlevel 1 (
  echo.
  echo [CONSEIL] Pour mieux traiter les photos envoyees : dans C:\xampp\php\php.ini,
  echo           retirez le ; devant extension=gd
)
echo.
echo [OK] Termine. Double-cliquez maintenant sur lancer.bat
goto fin

:erreur
echo.
echo [ERREUR] L'installation s'est arretee. Verifiez que MySQL est vert dans XAMPP, puis relancez.
echo          Sinon, envoyez une capture de cette fenetre.

:fin
echo.
pause
