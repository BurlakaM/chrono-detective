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
    $script:headers = @{ Authorization = "Bearer $($player.token)" }

    $case = Invoke-Api Post '/api/v1/cases'
    "case $($case.id): $($case.status)"

    for ($i = 0; $i -lt 40 -and $case.status -eq 'preparing'; $i++) {
        Start-Sleep -Milliseconds 500
        $case = Invoke-Api Get "/api/v1/cases/$($case.id)"
    }
    if ($case.status -ne 'open') { throw "Case did not open, status: $($case.status)" }
    "open after world answered; trace found: $([bool]$case.caseFile.trace)"

    $evidence = Invoke-Api Post "/api/v1/cases/$($case.id)/inspections" @{ locationId = 'library'; hour = '17:00' }
    "inspected library 17:00: $(@($evidence.observations).Count) observation(s)"

    $verdict = Invoke-Api Post "/api/v1/cases/$($case.id)/accusation" @{ personId = 'ivanna' }
    "accused ivanna: $($verdict.status)"
    if (@('solved', 'failed') -notcontains $verdict.status) { throw 'No verdict.' }

    'SMOKE OK'
} catch {
    "SMOKE FAILED: $_"
    exit 1
}
exit 0
