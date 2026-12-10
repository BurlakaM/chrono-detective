param(
    [ValidateSet('setup', 'up', 'down', 'ci', 'smoke', 'failover', 'fix', 'logs', 'ps', 'trace')]
    [string]$Command = 'up',
    [string]$TraceId = '',
    [string]$Cell = 'cell-a'
)

$services = 'world', 'witness', 'game'
$cells = 'cell-a', 'cell-b'

# One cell: compose.yaml with the cell's env file. The root .env (optional) keeps shared overrides.
function Get-CellArguments($name) {
    $arguments = @('compose', '--project-directory', $PSScriptRoot, '-f', "$PSScriptRoot/compose.yaml")
    if (Test-Path "$PSScriptRoot/.env") { $arguments += '--env-file', "$PSScriptRoot/.env" }
    $arguments + @('--env-file', "$PSScriptRoot/infra/cells/$name.env")
}

function Invoke-Cell($name) {
    $arguments = Get-CellArguments $name
    docker @arguments @args
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

# Gateway, web and observability, shared by all cells.
function Invoke-Edge {
    docker compose --project-directory $PSScriptRoot -f "$PSScriptRoot/compose.edge.yaml" @args
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

switch ($Command) {
    'setup' {
        # Both cells use the same images and the same code, so one build and install is enough.
        Invoke-Cell 'cell-a' build
        foreach ($s in $services) { Invoke-Cell 'cell-a' run --rm --no-deps $s composer install }
    }
    'up' {
        foreach ($c in $cells) {
            Invoke-Cell $c up -d --build --wait world game witness postgres rabbitmq redis
            foreach ($s in $services) {
                Invoke-Cell $c exec -T $s php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
            }
            # Workers start after migrations; recreate them so they load fresh code.
            Invoke-Cell $c up -d --force-recreate world-relay world-consumer witness-consumer game-relay game-consumer
        }
        # The gateway joins the cells' networks, so it starts after them.
        Invoke-Edge up -d --wait
    }
    'smoke' { & "$PSScriptRoot/infra/smoke.ps1"; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE } }
    'failover' { & "$PSScriptRoot/infra/failover.ps1"; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE } }
    'down' {
        Invoke-Edge down
        foreach ($c in $cells) { Invoke-Cell $c down }
    }
    'ci' {
        foreach ($s in $services) {
            Invoke-Cell 'cell-a' run --rm $s composer ci
            Invoke-Cell 'cell-a' run --rm --no-deps -v "$PSScriptRoot/infra:/infra:ro" $s sh /infra/check-arch-probe.sh
        }
        # Frontend: types, tests, build. node_modules live in a volume, not on the Windows disk.
        Invoke-Edge run --rm --no-deps web sh -c 'npm ci --no-audit --no-fund && npm run ci'
    }
    'fix' { foreach ($s in $services) { Invoke-Cell 'cell-a' run --rm --no-deps $s composer cs:fix } }
    # Logs of one cell: .\dev.ps1 logs -Cell cell-b
    'logs' { Invoke-Cell $Cell logs -f --tail=100 }
    'ps' {
        foreach ($c in $cells) { Invoke-Cell $c ps }
        Invoke-Edge ps
    }
    # One request across all services and cells: .\dev.ps1 trace -TraceId <id from the X-Trace-Id header>
    'trace' {
        if ($TraceId -notmatch '^[0-9a-f]{32}$') { throw 'Pass -TraceId with the 32 hex characters from the X-Trace-Id response header.' }
        $lines = foreach ($c in $cells) {
            $arguments = Get-CellArguments $c
            docker @arguments logs --no-color --timestamps | Select-String -SimpleMatch $TraceId | ForEach-Object { "$c " + ($_.Line -replace '"syslog_level".*$', '') }
        }
        $lines
    }
}
