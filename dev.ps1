param(
    [ValidateSet('setup', 'up', 'down', 'ci', 'smoke', 'fix', 'logs', 'ps', 'trace')]
    [string]$Command = 'up',
    [string]$TraceId = ''
)

$services = 'world', 'witness', 'game'

function Invoke-Compose {
    docker compose --project-directory $PSScriptRoot @args
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

switch ($Command) {
    'setup' {
        Invoke-Compose build
        foreach ($s in $services) { Invoke-Compose run --rm --no-deps $s composer install }
    }
    'up' {
        Invoke-Compose up -d --build --wait world game witness web traefik postgres rabbitmq redis prometheus grafana
        foreach ($s in 'world', 'witness', 'game') {
            Invoke-Compose exec -T $s php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
        }
        # Workers start after migrations; recreate them so they load fresh code.
        Invoke-Compose up -d --force-recreate world-relay world-consumer witness-consumer game-relay game-consumer
    }
    'smoke' { & "$PSScriptRoot/infra/smoke.ps1"; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE } }
    'down' { Invoke-Compose down }
    'ci' {
        foreach ($s in $services) {
            Invoke-Compose run --rm $s composer ci
            Invoke-Compose run --rm --no-deps -v "$PSScriptRoot/infra:/infra:ro" $s sh /infra/check-arch-probe.sh
        }
        # Фронтенд: типи, тести, збірка. node_modules лежать у томі, а не на диску Windows.
        Invoke-Compose run --rm --no-deps web sh -c 'npm ci --no-audit --no-fund && npm run ci'
    }
    'fix' { foreach ($s in $services) { Invoke-Compose run --rm --no-deps $s composer cs:fix } }
    'logs' { Invoke-Compose logs -f --tail=100 }
    'ps' { Invoke-Compose ps }
    # One request across all services: .\dev.ps1 trace -TraceId <id from the X-Trace-Id header>
    'trace' {
        if ($TraceId -notmatch '^[0-9a-f]{32}$') { throw 'Pass -TraceId with the 32 hex characters from the X-Trace-Id response header.' }
        docker compose --project-directory $PSScriptRoot logs --no-color --timestamps | Select-String -SimpleMatch $TraceId | ForEach-Object { $_.Line -replace '"syslog_level".*$', '' }
    }
}
