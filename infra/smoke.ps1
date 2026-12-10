# Plays one case over HTTP against the running stack. ASCII only (Windows PowerShell 5.1).
$ErrorActionPreference = 'Stop'
$base = if ($env:CHRONO_URL) { $env:CHRONO_URL } else { 'http://127.0.0.1:8080' }

function Invoke-Api($Method, $Path, $Body) {
    $params = @{ Method = $Method; Uri = "$base$Path"; Headers = $script:headers; UseBasicParsing = $true }
    if ($Body) { $params.Body = ($Body | ConvertTo-Json); $params.ContentType = 'application/json' }
    Invoke-RestMethod @params
}

try {
    $script:headers = @{}
    $player = Invoke-Api Post '/api/v1/players'
    $cell = $player.token.Split('.')[0]
    "player lives in $cell"
    $trace = -join ((1..32) | ForEach-Object { '{0:x}' -f (Get-Random -Maximum 16) })
    $script:headers = @{ Authorization = "Bearer $($player.token)"; traceparent = "00-$trace-00f067aa0ba902b7-01" }

    $case = Invoke-Api Post '/api/v1/cases'
    "case $($case.id): $($case.status)"

    for ($i = 0; $i -lt 40 -and $case.status -eq 'preparing'; $i++) {
        Start-Sleep -Milliseconds 500
        $case = Invoke-Api Get "/api/v1/cases/$($case.id)"
    }
    if ($case.status -ne 'open') { throw "Case did not open, status: $($case.status)" }
    "open after world answered; trace found: $([bool]$case.caseFile.trace)"

    # One trace id must be visible in every service the request touched: game -> RabbitMQ -> world -> RabbitMQ -> game.
    $logs = docker compose --project-directory (Split-Path $PSScriptRoot) -p $cell logs --no-color game-consumer world-consumer 2>&1 | Out-String
    foreach ($worker in 'world-consumer', 'game-consumer') {
        if ($logs -notmatch "(?m)^$worker-1\s+\|.*$trace") { throw "Trace $trace is missing in $worker logs." }
    }
    "trace $trace seen in world and game consumers"

    $evidence = Invoke-Api Post "/api/v1/cases/$($case.id)/inspections" @{ locationId = 'library'; hour = '17:00' }
    "inspected library 17:00: $(@($evidence.observations).Count) observation(s)"

    # Witness knowledge arrives on its own queue, so retry a few times.
    $testimony = $null
    for ($i = 0; $i -lt 20 -and $null -eq $testimony; $i++) {
        try {
            $testimony = Invoke-Api Post "/api/v1/cases/$($case.id)/witnesses/olena/questions" @{ question = -join ([char[]](0x041a,0x043e,0x0433,0x043e,0x0020,0x0442,0x0438,0x0020,0x0431,0x0430,0x0447,0x0438,0x043b,0x0430,0x0020,0x0443,0x0020,0x0431,0x0456,0x0431,0x043b,0x0456,0x043e,0x0442,0x0435,0x0446,0x0456,0x0020,0x0432,0x0432,0x0435,0x0447,0x0435,0x0440,0x0456,0x003f)) }
        } catch {
            Start-Sleep -Milliseconds 500
        }
    }
    if ($null -eq $testimony) { throw 'Witness did not answer.' }
    "olena says: $($testimony.reply) [mood $($testimony.mood), degraded $($testimony.degraded), facts $(@($testimony.revealedFacts).Count)]"

    # Time branch: divert petro (who never goes there) to the workshop at 20:00, wait for world, look at the same hour in both histories.
    $branches = Invoke-Api Post "/api/v1/cases/$($case.id)/branches" @{ personId = 'petro'; locationId = 'workshop'; time = '20:00' }
    $branch = @($branches.branches)[0]
    for ($i = 0; $i -lt 40 -and -not $branch.ready; $i++) {
        Start-Sleep -Milliseconds 500
        $branch = @((Invoke-Api Get "/api/v1/cases/$($case.id)/branches").branches)[0]
    }
    if (-not $branch.ready) { throw 'Branch was not recorded.' }
    $alt = Invoke-Api Post "/api/v1/cases/$($case.id)/branches/$($branch.id)/inspections" @{ locationId = 'workshop'; hour = '20:00' }
    $main = Invoke-Api Post "/api/v1/cases/$($case.id)/inspections" @{ locationId = 'workshop'; hour = '20:00' }
    "branch workshop 20:00: $(@($alt.observations).Count) observation(s); main: $(@($main.observations).Count)"
    if (@($alt.observations | Where-Object { $_.personId -eq 'petro' }).Count -eq 0) { throw 'Petro is not in the workshop in the branch.' }
    if (@($main.observations | Where-Object { $_.personId -eq 'petro' }).Count -ne 0) { throw 'The main history was changed.' }

    $verdict = Invoke-Api Post "/api/v1/cases/$($case.id)/accusation" @{ personId = 'ivanna' }
    "accused ivanna: $($verdict.status)"
    if (@('solved', 'failed') -notcontains $verdict.status) { throw 'No verdict.' }

    'SMOKE OK'
} catch {
    "SMOKE FAILED: $_"
    exit 1
}
exit 0
