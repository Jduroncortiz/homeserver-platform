@echo off

docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap down
if errorlevel 1 exit /b %errorlevel%
