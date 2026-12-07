@echo off

docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap up -d --build
if errorlevel 1 exit /b %errorlevel%
docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap ps
if errorlevel 1 exit /b %errorlevel%

echo.
echo Recovery bootstrap UI: http://localhost:18180/
echo Recovery bootstrap WebSocket: ws://localhost:18181/
