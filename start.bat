@echo off
rem Starts the cafe tutorial on Windows. Double-click this file, or run: start.bat
rem Uses php\php.exe if a portable PHP folder sits next to this file, otherwise PHP on the PATH.
cd /d "%~dp0"
echo Starting on http://localhost:8000  (close this window to stop)
if exist "php\php.exe" (
  "php\php.exe" -S localhost:8000 -t public
) else (
  php -S localhost:8000 -t public
)
pause
