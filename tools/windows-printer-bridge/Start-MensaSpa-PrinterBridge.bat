@echo off
setlocal
if "%MENSA_SPA_ALLOWED_ORIGIN%"=="" (
  echo Enter the exact origin used to open MensaSpa, including http/https and port if present.
  echo Example: http://mensaspa.test or http://127.0.0.1:8000
  set /p MENSA_SPA_ALLOWED_ORIGIN=Allowed MensaSpa origin: 
)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0MensaSpa-PrinterBridge.ps1"
endlocal
