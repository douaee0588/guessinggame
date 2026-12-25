@echo off
rem  Cherche le PHP de XAMPP et le met dans la variable PHP. Appele par installer.bat et lancer.bat.
set "PHP="
rem  1. Le dossier de XAMPP ecrit a la main lors de l'installation
if not exist "%~dp0xampp.txt" goto voisin
set /p XAMPP_ECRIT=<"%~dp0xampp.txt"
if exist "%XAMPP_ECRIT%\php\php.exe" set "PHP=%XAMPP_ECRIT%\php\php.exe"
if defined PHP exit /b 0
:voisin
rem  2. Le XAMPP qui contient ce dossier (xampp\htdocs\syynkra), meme un dossier plus bas
for %%D in ("%~dp0..\..\.." "%~dp0..\..\..\..") do if not defined PHP if exist "%%~fD\php\php.exe" set "PHP=%%~fD\php\php.exe"
if defined PHP exit /b 0
rem  3. Les endroits habituels, sur chaque disque
for %%L in (C D E F G H) do for %%N in (xampp xampp8 xampp82 "Program Files\xampp" "Program Files (x86)\xampp") do if not defined PHP if exist "%%L:\%%~N\php\php.exe" set "PHP=%%L:\%%~N\php\php.exe"
if defined PHP exit /b 0
rem  4. Un PHP deja connu de Windows
for /f "delims=" %%P in ('where php.exe 2^>nul') do if not defined PHP set "PHP=%%P"
exit /b 0
