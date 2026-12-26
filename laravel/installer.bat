@echo off
setlocal
rem ==================================================================
rem  SYNKRA (Laravel) - installation avec XAMPP (usage LOCAL)
rem  Demarrez MySQL dans XAMPP, puis double-cliquez ici.
rem  XAMPP et ce dossier peuvent etre a n'importe quel endroit.
rem  Base : plateforme_saas_v3. Si elle existe deja, vos comptes, vos
rem  entreprises et vos commandes restent : rien n'est efface.
rem ==================================================================
cd /d "%~dp0"

if exist "vendor\autoload.php" goto chercher_php
echo [ERREUR] Le dossier vendor manque.
echo          Clic droit sur le zip, puis "Extraire tout", et relancez depuis le dossier extrait.
goto fin

:chercher_php
call "%~dp0outils\trouver-php.bat"
if defined PHP goto php_trouve
echo [ERREUR] XAMPP est introuvable sur cet ordinateur.
echo          Installez XAMPP avec PHP 8.2, puis relancez.
echo          S'il est deja installe, ecrivez son dossier (exemple : D:\outils\xampp)
set "DOSSIER="
set /p "DOSSIER=Dossier de XAMPP : "
if not defined DOSSIER goto fin
if not exist "%DOSSIER%\php\php.exe" goto chercher_php
>"outils\xampp.txt" echo %DOSSIER%
goto chercher_php

:php_trouve
echo PHP trouve : %PHP%
"%PHP%" -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);"
if not errorlevel 1 goto version_ok
echo [ERREUR] Ce PHP est trop ancien ou ne demarre pas. Il faut PHP 8.2 ou plus recent :
echo          installez un XAMPP recent avec son installateur normal, puis relancez.
goto fin

:version_ok
"%PHP%" -r "exit(extension_loaded('pdo_mysql') && extension_loaded('mbstring') && extension_loaded('fileinfo') && extension_loaded('openssl') ? 0 : 1);"
if not errorlevel 1 goto extensions_ok
echo [ERREUR] Dans le fichier php.ini de XAMPP, retirez le ; devant ces lignes, puis relancez :
echo          extension=pdo_mysql   extension=mbstring   extension=fileinfo   extension=openssl
goto fin

:extensions_ok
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
if not errorlevel 1 goto cle_prete
"%PHP%" artisan key:generate --force
if errorlevel 1 goto erreur
:cle_prete

rem Photos envoyees sur l'ancien site : copiees, jamais deplacees ni remplacees.
if not exist "..\syynkra-ancien\uploads\boutiques" goto base
echo Copie des photos de l'ancien site ...
robocopy "..\syynkra-ancien\uploads\boutiques" "public\uploads\boutiques" /e /xc /xn /xo /njh /njs /ndl /nfl >nul

:base
rem Pages gardees en memoire par la version precedente : refaites avec les nouveaux fichiers.
"%PHP%" artisan view:clear
if errorlevel 1 goto erreur
echo Installation de la base plateforme_saas_v3 ...
"%PHP%" artisan migrate --force --seed
if errorlevel 1 goto erreur

"%PHP%" -r "exit(extension_loaded('gd') ? 0 : 1);"
if not errorlevel 1 goto termine
echo.
echo [CONSEIL] Pour mieux traiter les photos envoyees : dans le fichier php.ini de XAMPP,
echo           retirez le ; devant extension=gd
:termine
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
