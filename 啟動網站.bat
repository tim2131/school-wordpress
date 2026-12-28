@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"
title 學校 WordPress 網站

docker info >nul 2>&1
if not errorlevel 1 goto up
echo 正在打開 Docker Desktop，第一次大約要一分鐘…
if exist "%ProgramFiles%\Docker\Docker\Docker Desktop.exe" start "" "%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
set n=0
:waitdocker
timeout /t 5 /nobreak >nul
docker info >nul 2>&1
if not errorlevel 1 goto up
set /a n+=1
if %n% lss 48 goto waitdocker
echo.
echo Docker 沒有打開。請先手動開啟 Docker Desktop，再按兩下這個檔案。
pause
exit /b 1

:up
echo 正在啟動兩個網站（第一次要下載和安裝，大約 5 到 10 分鐘；之後十幾秒）…
docker compose up -d --build
if errorlevel 1 goto fail

set n=0
:waitsite
curl -s -f -o nul http://localhost:8081/en/ && curl -s -f -o nul http://localhost:8082/en/ && goto open
timeout /t 5 /nobreak >nul
set /a n+=1
if %n% lss 180 goto waitsite
goto fail

:open
start "" http://localhost:8081/
start "" http://localhost:8082/
echo.
echo 好了，兩個網站已經在瀏覽器打開：
echo   高中     http://localhost:8081/     後台 http://localhost:8081/wp-admin/
echo   會計系   http://localhost:8082/     後台 http://localhost:8082/wp-admin/
echo   帳號 editor    密碼 demo-local-only
echo.
echo 不用的時候，按兩下「停止網站.bat」。你改過的內容會留著。
pause
exit /b 0

:fail
echo.
echo 沒有順利啟動，下面是最後的紀錄：
docker compose logs --tail=30
pause
exit /b 1
