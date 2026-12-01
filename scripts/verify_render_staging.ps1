# Verify Render staging health endpoints. Prints PASS/FAIL. No tokens.
param(
    [Parameter(Mandatory = $true)][string]$PhpUrl,
    [Parameter(Mandatory = $true)][string]$SpecialtyUrl,
    [Parameter(Mandatory = $true)][string]$AssistantUrl
)

$ErrorActionPreference = "Stop"
function Probe([string]$Name, [string]$Url, [scriptblock]$Check) {
    try {
        $resp = Invoke-WebRequest -UseBasicParsing -Uri $Url -TimeoutSec 40
        $body = $resp.Content
        $ok = ($resp.StatusCode -ge 200 -and $resp.StatusCode -lt 300) -and (& $Check $body)
        if ($ok) { Write-Host "PASS  $Name" } else { Write-Host "FAIL  $Name  status=$($resp.StatusCode)" }
        return $ok
    } catch {
        Write-Host "FAIL  $Name  $($_.Exception.Message)"
        return $false
    }
}

$php = $PhpUrl.TrimEnd("/") + "/health.php"
$f01 = $SpecialtyUrl.TrimEnd("/") + "/health"
$f02 = $AssistantUrl.TrimEnd("/") + "/health"

$a = Probe "php_health" $php { param($b) $b -match '"app"\s*:\s*"edoc"' }
$b = Probe "php_database" $php { param($b) $b -match '"database"\s*:\s*true' }
$c = Probe "f01_health" $f01 { param($b) $b -match '"ok"\s*:\s*true' -or $b -match '"model_loaded"\s*:\s*true' }
$d = Probe "f02_health" $f02 { param($b) $b -match '"ok"\s*:\s*true' -and $b -match 'edoc-assistant' }

if ($a -and $b -and $c -and $d) { exit 0 }
exit 1
