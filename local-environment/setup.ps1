# Level_UP_Live - first-time setup for Windows PowerShell
$ErrorActionPreference = "Stop"
Set-Location -Path $PSScriptRoot

Write-Host "`n[1/5] Building images and starting services..." -ForegroundColor Cyan
docker compose up -d --build
if ($LASTEXITCODE -ne 0) { throw "docker compose up failed." }

Write-Host "`n[2/5] Waiting for MySQL to become ready..." -ForegroundColor Cyan

$mysqlContainer = docker compose ps -q mysql

if ($LASTEXITCODE -ne 0 -or [string]::IsNullOrWhiteSpace($mysqlContainer)) {
    throw "Could not find the MySQL container."
}

$ready = $false

for ($attempt = 1; $attempt -le 60; $attempt++) {
    $health = docker inspect --format '{{.State.Health.Status}}' $mysqlContainer 2>$null
    $inspectExitCode = $LASTEXITCODE

    if ($inspectExitCode -eq 0 -and $health.Trim() -eq "healthy") {
        $ready = $true
        break
    }

    Start-Sleep -Seconds 3
}

if (-not $ready) {
    docker compose logs mysql
    throw "MySQL did not become ready within 180 seconds. Check the MySQL logs."
}
Write-Host "`n[3/5] Installing PHP dependencies..." -ForegroundColor Cyan
docker compose exec -T app composer install --no-interaction
if ($LASTEXITCODE -ne 0) { throw "Composer install failed." }

Write-Host "`n[4/5] Creating database tables..." -ForegroundColor Cyan
docker compose exec -T app php spark migrate
if ($LASTEXITCODE -ne 0) { throw "Database migrations failed." }

Write-Host "`n[5/5] Loading demonstration data..." -ForegroundColor Cyan
docker compose exec -T app php spark db:seed LevelUpSeeder
if ($LASTEXITCODE -ne 0) { throw "LevelUpSeeder failed." }

Write-Host "`nLevel_UP_Live is ready: http://localhost:8080" -ForegroundColor Green
Write-Host "Creator Studio: http://localhost:8080/creator"
Write-Host "phpMyAdmin:     http://localhost:8081"
