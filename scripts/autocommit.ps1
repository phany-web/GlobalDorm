<#
    DormPay - auto-commit watcher
    =============================
    Watches the repository and automatically commits any change that has
    been quiet for a few seconds. The post-commit hook then pushes it to
    origin automatically, so your work is always saved AND published.

    Usage:
        powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1                    # watch (default)
        powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1 -Once              # one pass, then exit
        powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1 -QuietSeconds 30   # wait longer
        powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1 -IntervalSeconds 10

    Stop with Ctrl+C.
#>

param(
    [int]$IntervalSeconds = 5,
    [int]$QuietSeconds    = 15,
    [string]$MessagePrefix = 'chore(auto)',
    [switch]$Once
)

$ErrorActionPreference = 'Stop'

$root = (& git rev-parse --show-toplevel 2>$null)
if (-not $root) { throw 'Not inside a git repository.' }
Set-Location $root

$logFile = Join-Path $root 'scripts/autocommit.log'

function Write-Log {
    param([string]$Message)
    $line = '[{0}] {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Message
    Write-Host $line
    try { Add-Content -Path $logFile -Value $line -Encoding utf8 } catch { }
}

Write-Log '========================================'
Write-Log "auto-commit watcher started"
Write-Log "  repo    : $root"
Write-Log "  poll    : every ${IntervalSeconds}s"
Write-Log "  commit  : after ${QuietSeconds}s of no changes"
Write-Log "  push    : handled by .git/hooks/post-commit"
Write-Log '  stop    : Ctrl+C'
Write-Log '========================================'

$lastSnapshot  = ''
$lastChangeAt  = Get-Date

while ($true) {
    $snapshot = ((& git status --porcelain) -join "`n")

    if ($snapshot -ne $lastSnapshot) {
        $lastSnapshot = $snapshot
        $lastChangeAt = Get-Date
    }

    $hasChanges = $snapshot.Trim().Length -gt 0

    if ($hasChanges) {
        $quietFor = ((Get-Date) - $lastChangeAt).TotalSeconds

        if ($Once -or $quietFor -ge $QuietSeconds) {
            $files = @($snapshot -split "`n" | Where-Object { $_.Trim().Length -gt 0 })

            & git add -A | Out-Null
            & git diff --cached --quiet
            $stagedSomething = ($LASTEXITCODE -ne 0)

            if ($stagedSomething) {
                $message = '{0} : {1} file(s) changed' -f $MessagePrefix, $files.Count
                & git commit -m $message | Out-Null

                if ($LASTEXITCODE -eq 0) {
                    Write-Log "committed $($files.Count) file(s)  ->  $message"
                } else {
                    Write-Log 'commit failed - see git output above'
                }
            }

            $lastSnapshot = ((& git status --porcelain) -join "`n")
            $lastChangeAt = Get-Date
        }
    }

    if ($Once) { break }
    Start-Sleep -Seconds $IntervalSeconds
}

Write-Log 'watcher stopped'
