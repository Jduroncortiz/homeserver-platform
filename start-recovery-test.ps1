$ErrorActionPreference = 'Stop'

$composeArgs = @('--env-file', '.env.recovery', '-p', 'homeserver-recovery-bootstrap')

docker compose @composeArgs up -d --build
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

docker compose @composeArgs ps
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host ''
Write-Host 'Recovery bootstrap UI: http://localhost:18180/'
Write-Host 'Recovery bootstrap WebSocket: ws://localhost:18181/'
