<#
    DormPay - Docker helper
    =======================
    One short word instead of the whole "docker compose exec app php artisan ..."
    incantation, plus the two compose files for the development setup.

    Examples
    --------
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 up
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 ps
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 logs app
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 sh
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 artisan "route:list"
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 artisan "migrate:fresh --seed"
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 seed
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 mysql
        powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 down -Volumes

    Commands
    --------
        up            build the images and start the stack (web on :8000)
        up -NoBuild   start it again without rebuilding
        dev           the same, plus Vite hot reload on :5173
        down          stop everything (the database and uploads are kept)
        down -Volumes stop and delete the database and the uploads
        build         rebuild the images only
        start/stop/restart/ps
        logs [service]  follow the logs (all services, or just one)
        sh            a shell inside the app container
        artisan "..." run an artisan command
        composer "..." run composer inside the app container
        seed          migrate:fresh --seed  (WIPES the database)
        fresh         migrate:fresh
        test          php artisan test, against an in-memory SQLite database
        mysql         a MySQL client on the db container
        worker        start the optional queue worker (profile "worker")
        tools         start the optional Adminer UI on :8080 (profile "tools")

    Anything you pass to "artisan", "composer" or "logs" must be quoted when it
    contains spaces or --flags; PowerShell would otherwise read "--seed" as one
    of this script's own parameters.
#>

[CmdletBinding()]
param(
    [Parameter(Position = 0)]
    [string] $Command = 'help',

    # One quoted string: "migrate:fresh --seed", "route:list", "app", ...
    [Parameter(Position = 1)]
    [string] $CommandArgs = '',

    [switch] $Volumes,
    [switch] $NoBuild
)

$ErrorActionPreference = 'Stop'

# Always run from the repository root, whatever the caller's directory is.
$repo = Split-Path $PSScriptRoot -Parent
Set-Location $repo

# Docker Desktop ships "docker compose" (v2); the standalone "docker-compose"
# (v1) is only used as a fallback.
$dockerExe = 'docker'
$dockerArgs = @('compose')

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    if (Get-Command docker-compose -ErrorAction SilentlyContinue) {
        $dockerExe = 'docker-compose'
        $dockerArgs = @()
    }
    else {
        throw 'Docker was not found. Install Docker Desktop first: https://www.docker.com/products/docker-desktop/'
    }
}

function Invoke-Compose {
    # Deliberately *no* parameter block: an advanced function would bind "-e",
    # "-d" and friends to its own (common) parameters - "-d" would silently
    # become "-Debug" and vanish from the command. Everything lands in $args.
    Write-Host "  > $dockerExe $(($dockerArgs + $args) -join ' ')" -ForegroundColor DarkGray

    & $dockerExe @($dockerArgs + $args)

    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

function Invoke-Artisan {
    param([string] $Line)

    $parts = @($Line -split '\s+' | Where-Object { $_ -ne '' })

    if ($parts.Count -eq 0) { $parts = @('about') }

    Invoke-Compose exec app php artisan @parts
}

function Show-Help {
    Write-Host ''
    Write-Host '  DormPay - Docker helper' -ForegroundColor Green
    Write-Host ''
    Write-Host '    up | dev | down [-Volumes] | ps | logs [service] | sh' -ForegroundColor Gray
    Write-Host '    artisan "<command>" | composer "<args>" | seed | fresh | test' -ForegroundColor Gray
    Write-Host '    mysql | worker | tools | build | start | stop | restart' -ForegroundColor Gray
    Write-Host ''
    Write-Host '    Example:  powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 up' -ForegroundColor DarkGray
    Write-Host ''
}

switch ($Command.ToLowerInvariant()) {
    'up' {
        if ($NoBuild) { Invoke-Compose up -d } else { Invoke-Compose up -d --build }
    }
    'dev' {
        Invoke-Compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
    }
    'down' {
        if ($Volumes) { Invoke-Compose down -v } else { Invoke-Compose down }
    }
    'build'   { Invoke-Compose build }
    'start'   { Invoke-Compose start }
    'stop'    { Invoke-Compose stop }
    'restart' { Invoke-Compose restart }
    'ps'      { Invoke-Compose ps }
    'sh'      { Invoke-Compose exec app sh }
    'logs' {
        if ($CommandArgs) { Invoke-Compose logs -f $CommandArgs } else { Invoke-Compose logs -f }
    }
    'artisan' { Invoke-Artisan $CommandArgs }
    'composer' {
        $parts = @($CommandArgs -split '\s+' | Where-Object { $_ -ne '' })
        if ($parts.Count -eq 0) { $parts = @('--version') }
        Invoke-Compose exec app composer @parts
    }
    'seed'  { Invoke-Compose exec app php artisan migrate:fresh --seed --force }
    'fresh' { Invoke-Compose exec app php artisan migrate:fresh --force }
    'test'  { Invoke-Compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test }
    'mysql' { Invoke-Compose exec db mysql -u dormpay -pdormpay globaldormdb1 }
    'worker' { Invoke-Compose --profile worker up -d queue }
    'tools'  { Invoke-Compose --profile tools up -d adminer }
    'help'   { Show-Help }
    default {
        Write-Host "Unknown command: $Command" -ForegroundColor Red
        Show-Help
        exit 1
    }
}
