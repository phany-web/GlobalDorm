<#
    DormPay - install git hooks
    ===========================
    Copies the versioned hooks from scripts/ into .git/hooks/ so that
    every commit is pushed to origin automatically.

    Usage:
        powershell -ExecutionPolicy Bypass -File scripts/install-hooks.ps1
#>

$ErrorActionPreference = 'Stop'

$root = (& git rev-parse --show-toplevel 2>$null)
if (-not $root) { throw 'Not inside a git repository.' }
Set-Location $root

$hooksDir = Join-Path $root '.git/hooks'
if (-not (Test-Path $hooksDir)) { New-Item -ItemType Directory -Force -Path $hooksDir | Out-Null }

$source = Join-Path $root 'scripts/post-commit'
if (-not (Test-Path $source)) { throw "Missing hook source: $source" }

$target = Join-Path $hooksDir 'post-commit'

# Copy + force LF endings (Git for Windows runs hooks through sh,
# and a CRLF in the shebang line breaks them).
$content = [System.IO.File]::ReadAllText($source).Replace("`r`n", "`n").Replace("`r", "`n")
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($target, $content, $utf8NoBom)

Write-Host ''
Write-Host '  DormPay git hooks installed' -ForegroundColor Green
Write-Host "  hook    : $target"
Write-Host "  effect  : every commit is auto-pushed to origin/<branch>"
Write-Host '  remove  : Remove-Item .git/hooks/post-commit'
Write-Host ''
