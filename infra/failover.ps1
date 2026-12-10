# Stops cell-a and checks that cell-b keeps working, then brings cell-a back. ASCII only (Windows PowerShell 5.1).
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot
$base = if ($env:CHRONO_URL) { $env:CHRONO_URL } else { 'http://127.0.0.1:8080' }

function Invoke-Api($Method, $Path, $Token, $Body) {
    $params = @{ Method = $Method; Uri = "$base$Path"; Headers = @{}; UseBasicParsing = $true; TimeoutSec = 30 }
    if ($Token) { $params.Headers.Authorization = "Bearer $Token" }
    if ($Body) { $params.Body = ($Body | ConvertTo-Json); $params.ContentType = 'application/json' }
    Invoke-RestMethod @params
}

function Get-Status($Path, $Token) {
    try {
        $null = Invoke-Api Get $Path $Token
        200
    } catch {
        if ($_.Exception.Response) { [int]$_.Exception.Response.StatusCode } else { 0 }
    }
}

# Registration is balanced between healthy cells, so a few attempts reach the wanted one.
function New-Player($Cell) {
    for ($i = 0; $i -lt 10; $i++) {
        $token = (Invoke-Api Post '/api/v1/players').token
        if ($token.StartsWith("$Cell.")) { return $token }
    }
    throw "No new player landed in $Cell."
}

function Open-Case($Token) {
    $case = Invoke-Api Post '/api/v1/cases' $Token
    for ($i = 0; $i -lt 60 -and $case.status -eq 'preparing'; $i++) {
        Start-Sleep -Milliseconds 500
        $case = Invoke-Api Get "/api/v1/cases/$($case.id)" $Token
    }
    if ($case.status -ne 'open') { throw "Case did not open, status: $($case.status)" }
    $case.id
}

try {
    $tokenA = New-Player 'cell-a'
    $tokenB = New-Player 'cell-b'
    $caseA = Open-Case $tokenA
    $caseB = Open-Case $tokenB
    "before: case in cell-a $caseA, case in cell-b $caseB"

    try {
        docker compose --project-directory $root -p cell-a stop
        if ($LASTEXITCODE -ne 0) { throw 'Could not stop cell-a.' }

        # The gateway needs a few health checks to drop the stopped cell from registration.
        $inB = 0
        for ($i = 0; $i -lt 40 -and $inB -lt 6; $i++) {
            try {
                if ((Invoke-Api Post '/api/v1/players').token.StartsWith('cell-b.')) { $inB++ } else { $inB = 0 }
            } catch {
                $inB = 0
                Start-Sleep -Milliseconds 500
            }
        }
        if ($inB -lt 6) { throw 'New players do not settle in cell-b.' }
        'cell-a stopped: new players go to cell-b'

        $null = Invoke-Api Post "/api/v1/cases/$caseB/inspections" $tokenB @{ locationId = 'library'; hour = '17:00' }
        $testimony = Invoke-Api Post "/api/v1/cases/$caseB/witnesses/olena/questions" $tokenB @{ question = 'Hello?' }
        $newCase = Open-Case (New-Player 'cell-b')
        "cell-b works: old case inspected, witness answered (degraded $($testimony.degraded)), new case $newCase opened"

        $status = Get-Status "/api/v1/cases/$caseA" $tokenA
        if (@(502, 503, 504) -notcontains $status) { throw "Expected a gateway error for cell-a, got $status." }
        "cell-a players get $status while it is down"
    } finally {
        docker compose --project-directory $root -p cell-a start
    }

    for ($i = 0; $i -lt 90 -and (Get-Status "/api/v1/cases/$caseA" $tokenA) -ne 200; $i++) { Start-Sleep -Seconds 1 }
    $after = Invoke-Api Get "/api/v1/cases/$caseA" $tokenA
    if ($after.status -ne 'open') { throw "The old case in cell-a is lost, status: $($after.status)" }
    $null = Open-Case $tokenA
    'cell-a is back: the old case is still open and new cases are processed'

    'FAILOVER OK'
} catch {
    "FAILOVER FAILED: $_"
    exit 1
}
exit 0
