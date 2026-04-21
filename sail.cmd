@echo off
setlocal EnableExtensions EnableDelayedExpansion

set "WSL_CMD=cd /home/stan/template && ./vendor/bin/sail"

:collect
if "%~1"=="" goto run
set "ARG=%~1"
set "ARG=!ARG:"=\"!"
set "WSL_CMD=!WSL_CMD! "!ARG!""
shift
goto collect

:run
wsl.exe -e bash -lc "!WSL_CMD!"
exit /b %ERRORLEVEL%
