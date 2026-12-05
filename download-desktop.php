<?php
require_once __DIR__ . '/config/zip_helper.php';

// Always point the desktop installer to the live cloud URL so it works WITHOUT XAMPP.
// Only use the current request host if it is already a live public domain (not localhost/127.0.0.1).
$defaultLiveUrl = getenv('PUBLIC_APP_URL') ?: 'https://dkp-tournament-f50c.onrender.com/landing.php';
$host = $_SERVER['HTTP_HOST'] ?? '';
$hostNoPort = strtolower(preg_replace('/:\d+$/', '', $host));
$isLocalHost = ($hostNoPort === '' || $hostNoPort === 'localhost' || $hostNoPort === '127.0.0.1' || str_starts_with($hostNoPort, '192.168.') || str_starts_with($hostNoPort, '10.'));

if ($isLocalHost) {
    $appUrl = $defaultLiveUrl;
} else {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        ? 'https'
        : 'http';
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $appUrl = $scheme . '://' . $host . $basePath . '/landing.php';
}

$installBat = <<<BAT
@echo off
title Dinking Problems - Desktop App Installer
echo.
echo ==================================================
echo   DINKING PROBLEMS - WINDOWS DESKTOP INSTALLER
echo ==================================================
echo.

set "APP_DIR=%LOCALAPPDATA%\DKP-Tournament"
set "APP_URL={$appUrl}"
set "ICON_SRC=%~dp0dkp-icon.ico"
set "ICON_DST=%APP_DIR%\dkp-icon.ico"

if not exist "%APP_DIR%" mkdir "%APP_DIR%"
if exist "%ICON_SRC%" copy /Y "%ICON_SRC%" "%ICON_DST%" >nul

set "BROWSER="
if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" set "BROWSER=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
if not defined BROWSER if exist "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" set "BROWSER=%ProgramFiles%\Microsoft\Edge\Application\msedge.exe"
if not defined BROWSER if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" set "BROWSER=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if not defined BROWSER if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" set "BROWSER=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if not defined BROWSER if exist "%LocalAppData%\Google\Chrome\Application\chrome.exe" set "BROWSER=%LocalAppData%\Google\Chrome\Application\chrome.exe"

if not defined BROWSER (
    echo Microsoft Edge or Google Chrome was not found. Opening in default browser...
    start "" "%APP_URL%"
    pause
    exit /b
)

echo Creating Desktop and Start Menu shortcuts...
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "\$ws = New-Object -ComObject WScript.Shell; " ^
  "\$paths = @([Environment]::GetFolderPath('Desktop') + '\Dinking Problems.lnk', [Environment]::GetFolderPath('Programs') + '\Dinking Problems.lnk'); " ^
  "foreach (\$p in \$paths) { " ^
  "  \$s = \$ws.CreateShortcut(\$p); " ^
  "  \$s.TargetPath = '%BROWSER%'; " ^
  "  \$s.Arguments = '--app=%APP_URL%'; " ^
  "  \$s.WorkingDirectory = '%APP_DIR%'; " ^
  "  if (Test-Path '%ICON_DST%') { \$s.IconLocation = '%ICON_DST%'; } " ^
  "  \$s.Description = 'Dinking Problems - Pickleball Tournament System'; " ^
  "  \$s.Save(); " ^
  "}"

echo.
echo [OK] Installed! Shortcuts created on your Desktop and Start Menu.
echo Launching Dinking Problems Desktop App...
start "" "%BROWSER%" --app="%APP_URL%"
timeout /t 2 >nul
exit /b
BAT;

$uninstallBat = <<<BAT
@echo off
title Dinking Problems - Uninstaller
echo Removing Dinking Problems Desktop App shortcuts...
del /Q "%USERPROFILE%\Desktop\Dinking Problems.lnk" 2>nul
del /Q "%APPDATA%\Microsoft\Windows\Start Menu\Programs\Dinking Problems.lnk" 2>nul
rmdir /S /Q "%LOCALAPPDATA%\DKP-Tournament" 2>nul
echo [OK] Uninstalled.
pause
BAT;

$readmeTxt = <<<TXT
DINKING PROBLEMS — WINDOWS DESKTOP APP INSTALLER
=================================================

How to Install on Laptop / PC (Windows 10 / 11):
1. Extract this ZIP folder anywhere on your PC.
2. Double-click "Install-DKP-Tournament.bat".
3. It will create a "Dinking Problems" shortcut on your Desktop and Start Menu
   and launch the app in its own standalone desktop window.

App URL: {$appUrl}

To uninstall anytime, double-click "Uninstall-DKP-Tournament.bat".
TXT;

$now = time();
$entries = [
    [
        'name' => 'DKP-Tournament-Installer/Install-DKP-Tournament.bat',
        'content' => str_replace("\n", "\r\n", str_replace("\r\n", "\n", $installBat)),
        'mtime' => $now
    ],
    [
        'name' => 'DKP-Tournament-Installer/Uninstall-DKP-Tournament.bat',
        'content' => str_replace("\n", "\r\n", str_replace("\r\n", "\n", $uninstallBat)),
        'mtime' => $now
    ],
    [
        'name' => 'DKP-Tournament-Installer/README.txt',
        'content' => str_replace("\n", "\r\n", str_replace("\r\n", "\n", $readmeTxt)),
        'mtime' => $now
    ]
];

$icoPath = __DIR__ . '/assets/dkp-icon.ico';
if (is_file($icoPath)) {
    $entries[] = [
        'name' => 'DKP-Tournament-Installer/dkp-icon.ico',
        'content' => file_get_contents($icoPath),
        'mtime' => filemtime($icoPath)
    ];
}

outputZipArchive('DKP-Tournament-Desktop-Installer.zip', $entries);
