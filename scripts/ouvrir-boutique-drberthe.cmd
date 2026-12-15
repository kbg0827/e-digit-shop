@echo off
setlocal
cd /d "%~dp0.." || exit /b 1
set "previewPhp=%CD%\tests\runtime\php\php.exe"
if not exist "%previewPhp%" for %%P in (php.exe) do set "previewPhp=%%~$PATH:P"
if not exist "%previewPhp%" (
  echo PHP est introuvable sur cet ordinateur.
  pause
  exit /b 1
)
for %%P in ("%previewPhp%") do set "previewExt=%%~dpPext"
set /a "previewPort=20000 + %RANDOM% %% 12000" >nul
if not defined previewPort exit /b 1
set "EDIGIT_ENV_FILE=%CD%\tests\env.testing"
set "previewSessions=tests\runtime\drberthe-preview-sessions"
if not exist "%previewSessions%" mkdir "%previewSessions%"
set "previewUrl=http://127.0.0.1:%previewPort%/"
echo Boutique de Dr Berthe : %previewUrl%
echo Gardez cette fenetre ouverte pendant la visite. Ctrl+C arrete le serveur.
if not defined EDIGIT_PREVIEW_NO_BROWSER start "" /b powershell.exe -NoProfile -Command "$c=New-Object Net.WebClient; $c.Proxy=$null; foreach($i in 1..30){try{if($c.DownloadString($env:previewUrl).Contains('Dr Berthe')){Start-Process $env:previewUrl; break}}catch{}; Start-Sleep -Milliseconds 250}"
"%previewPhp%" -n -d "extension_dir=%previewExt%" -d extension=mbstring -d "session.save_path=%previewSessions%" -S 127.0.0.1:%previewPort% -t . scripts/preview-drberthe.php
if errorlevel 1 pause
