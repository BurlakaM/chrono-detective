param(
    [ValidateSet('setup', 'up', 'down', 'ci', 'fix', 'logs', 'ps')]
    [string]$Command = 'up'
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
        Invoke-Compose up -d --build --wait
        Invoke-Compose exec -T world php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    }
    'down' { Invoke-Compose down }
    'ci' {
        foreach ($s in $services) {
            Invoke-Compose run --rm $s composer ci
            Invoke-Compose run --rm --no-deps -v "$PSScriptRoot/infra:/infra:ro" $s sh /infra/check-arch-probe.sh
        }
    }
    'fix' { foreach ($s in $services) { Invoke-Compose run --rm --no-deps $s composer cs:fix } }
    'logs' { Invoke-Compose logs -f --tail=100 }
    'ps' { Invoke-Compose ps }
}
