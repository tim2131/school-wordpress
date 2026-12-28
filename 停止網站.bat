@echo off
chcp 65001 >nul
cd /d "%~dp0"
docker compose stop
echo 已停止。內容都還在，下次按兩下「啟動網站.bat」就會回來。
pause
