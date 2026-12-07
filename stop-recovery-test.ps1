$ErrorActionPreference = 'Stop'

$composeArgs = @('--env-file', '.env.recovery', '-p', 'homeserver-recovery-bootstrap')

docker compose @composeArgs down
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
