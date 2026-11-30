# BloodLink: open a TEST copy of this laptop's BloodLink to the internet, beside the real one.
#
#     powershell -ExecutionPolicy Bypass -File deploy\laptop\start-test-site.ps1
#     ... -Database bloodlink_staging -Port 8010 -SkipBuild -Tunnel cloudflare
#
# What makes it a test copy (all set on its own processes only; .env and .env.public are never read
# for mail or changed):
#   - its own database (default bloodlink_staging), so its cache, sessions and job queue are separate too;
#     build it first:  DB_DATABASE=bloodlink_staging php artisan migrate --force
#                      DB_DATABASE=bloodlink_staging php artisan bloodlink:simulate --on-map --force
#   - email is written to storage/logs/laravel.log, never sent;
#   - every page shows a "Test site" banner (APP_TEST_SITE);
#   - its own port and address: with Tailscale, the same machine address on port 8443
#     (https://<machine>.<tailnet>.ts.net:8443); otherwise a random trycloudflare.com address.
# Testers sign in with the simulated accounts (sim.*@bloodlink.demo, password "password").
# Uploaded files share storage/app/private with the real copy (random file names, so no clash).
# The real site (composer public) can run at the same time on port 8000 / 443.
#
# Ctrl+C stops the tunnel, web server, queue worker and scheduler together.

param(
    [string] $Database = 'bloodlink_staging',
    [int] $Port = 8010,
    [switch] $SkipBuild,
    [ValidateSet('auto', 'tailscale', 'cloudflare')] [string] $Tunnel = 'auto'
)

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
Set-Location $root

function Step($text) { Write-Host "`n==> $text" -ForegroundColor Green }
function Fail($text) { Write-Host "`n!!  $text" -ForegroundColor Red; exit 1 }

Step 'Checking what is needed'
foreach ($dir in "$env:ProgramFiles\Tailscale", "${env:ProgramFiles(x86)}\cloudflared", "$env:ProgramFiles\cloudflared") {
    if ((Test-Path $dir) -and ($env:Path -notlike "*$dir*")) { $env:Path += ";$dir" }
}

# Never point the test copy at the real database.
$realDb = (Select-String -Path '.env' -Pattern '^\s*DB_DATABASE\s*=\s*(.+)$' | Select-Object -First 1).Matches.Groups[1].Value.Trim().Trim('"')
if ($Database -eq $realDb) { Fail "$Database is the real database in .env. Use a separate one (default bloodlink_staging)." }
if ($Database -like '*_test') { Fail "$Database is a test-suite database; the tests wipe it on every run." }

$tailscaleUrl = $null
if ($Tunnel -ne 'cloudflare' -and (Get-Command tailscale -ErrorAction SilentlyContinue)) {
    try { $ts = tailscale status --json 2>$null | ConvertFrom-Json } catch { $ts = $null }
    if ($ts -and $ts.BackendState -eq 'Running' -and $ts.Self.DNSName) {
        $tailscaleUrl = 'https://' + $ts.Self.DNSName.TrimEnd('.') + ':8443'
    } elseif ($Tunnel -eq 'tailscale') {
        Fail 'Tailscale is installed but not signed in.'
    }
}
$Tunnel = if ($tailscaleUrl) { 'tailscale' } else { 'cloudflare' }
if ($Tunnel -eq 'cloudflare' -and -not (Get-Command cloudflared -ErrorAction SilentlyContinue)) {
    Fail 'cloudflared is not installed. Run:  winget install --id Cloudflare.cloudflared'
}
Write-Host "Tunnel: $Tunnel   Database: $Database   Port: $Port"

if (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue) { Fail "Port $Port is already in use. Pass -Port with another number." }

$settings = @{
    DB_DATABASE           = $Database
    APP_TEST_SITE         = 'true'
    APP_NAME              = 'BloodLink Test'   # also gives the test copy its own cookie names
    APP_DEBUG             = 'false'
    LOG_LEVEL             = 'warning'
    MAIL_MAILER           = 'log'
    TRUSTED_PROXIES       = '*'
    SESSION_SECURE_COOKIE = 'true'
    APP_FORCE_HTTPS       = 'true'
}
foreach ($key in $settings.Keys) { Set-Item -Path "Env:$key" -Value $settings[$key] }

php artisan config:clear | Out-Null
php artisan migrate:status *> $null
if ($LASTEXITCODE -ne 0) { Fail "Cannot reach database $Database. Start MySQL in XAMPP, and create and build the database first (see the top of this file)." }
if (php artisan migrate:status 2>$null | Select-String 'Pending') { Fail "$Database has migrations that have not run: DB_DATABASE=$Database php artisan migrate --force" }

Step 'Front-end build'
if (Test-Path 'public\hot') { Remove-Item 'public\hot'; Write-Host 'Removed public\hot (left over from npm run dev).' }
if ($SkipBuild) {
    if (-not (Test-Path 'public\build\manifest.json')) { Fail 'public\build is missing: run without -SkipBuild.' }
} else {
    npm run build
    if ($LASTEXITCODE -ne 0) { Fail 'npm run build failed.' }
}

$procs = @()
$logDir = Join-Path $root 'storage\logs'
$tag = 'test-site'
try {
    Step 'Opening the tunnel'
    $tunnelLog = Join-Path $logDir "$tag-tunnel.log"
    $tunnelOut = Join-Path $logDir "$tag-tunnel.out.log"
    Remove-Item $tunnelLog, $tunnelOut -ErrorAction SilentlyContinue
    $url = $null

    if ($Tunnel -eq 'tailscale') {
        # Foreground funnel on 8443, so the real site's 443 is left alone; it stops when this process ends.
        $procs += Start-Process tailscale -PassThru -WindowStyle Hidden `
            -ArgumentList 'funnel', '--https=8443', "$Port" `
            -RedirectStandardError $tunnelLog -RedirectStandardOutput $tunnelOut
        Start-Sleep -Seconds 6
        if ($procs[0].HasExited) { Fail "Tailscale Funnel did not start. See storage\logs\$tag-tunnel.log." }
        $url = $tailscaleUrl
    } else {
        $procs += Start-Process cloudflared -PassThru -WindowStyle Hidden `
            -ArgumentList 'tunnel', '--no-autoupdate', '--url', "http://127.0.0.1:$Port" `
            -RedirectStandardError $tunnelLog -RedirectStandardOutput $tunnelOut
        for ($i = 0; $i -lt 60 -and -not $url; $i++) {
            Start-Sleep -Seconds 1
            if ($procs[0].HasExited) { break }
            $hit = Select-String -Path $tunnelLog -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' -ErrorAction SilentlyContinue | Select-Object -First 1
            if ($hit) { $url = $hit.Matches[0].Value }
        }
        if (-not $url) { Fail "The tunnel did not start. See storage\logs\$tag-tunnel.log." }
    }
    $env:APP_URL = $url

    Step 'Starting the site, queue worker and scheduler'
    $router = Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    $procs += Start-Process php -PassThru -WindowStyle Hidden -WorkingDirectory (Join-Path $root 'public') `
        -ArgumentList '-S', "127.0.0.1:$Port", "`"$router`"" `
        -RedirectStandardError (Join-Path $logDir "$tag-web.log") -RedirectStandardOutput (Join-Path $logDir "$tag-web.out.log")
    $procs += Start-Process php -PassThru -WindowStyle Hidden `
        -ArgumentList 'artisan', 'queue:work', '--tries=3', '--timeout=60' `
        -RedirectStandardError (Join-Path $logDir "$tag-worker.err.log") -RedirectStandardOutput (Join-Path $logDir "$tag-worker.log")
    $procs += Start-Process php -PassThru -WindowStyle Hidden `
        -ArgumentList 'artisan', 'schedule:work' `
        -RedirectStandardError (Join-Path $logDir "$tag-scheduler.err.log") -RedirectStandardOutput (Join-Path $logDir "$tag-scheduler.log")

    Add-Type -Namespace BloodLinkTest -Name Power -MemberDefinition '[DllImport("kernel32.dll")] public static extern uint SetThreadExecutionState(uint esFlags);'
    [BloodLinkTest.Power]::SetThreadExecutionState([uint32]'0x80000001') | Out-Null

    $ok = $false
    for ($i = 0; $i -lt 30 -and -not $ok; $i++) {
        Start-Sleep -Seconds 2
        try { $ok = (Invoke-WebRequest "$url/up" -UseBasicParsing -TimeoutSec 10).StatusCode -eq 200 } catch { }
    }

    Write-Host ''
    Write-Host '  BloodLink TEST SITE is online at:' -ForegroundColor Green
    Write-Host "     $url" -ForegroundColor Cyan
    if (-not $ok) { Write-Host '  (It did not answer yet; give it a minute.)' -ForegroundColor Yellow }
    Write-Host '  Sign in as sim.bank@bloodlink.demo / password (Organization tab), or any sim.* account.'
    Write-Host "  Logs: storage\logs\$tag-*.log; emails go to storage\logs\laravel.log. Ctrl+C stops it."
    Write-Host ''

    while (-not ($procs | Where-Object { $_.HasExited })) { Start-Sleep -Seconds 2 }
    $dead = $procs | Where-Object { $_.HasExited } | Select-Object -First 1
    Write-Host "`n!!  $($dead.ProcessName) stopped (exit code $($dead.ExitCode)); shutting everything down." -ForegroundColor Red
}
finally {
    foreach ($p in $procs) {
        if ($p -and -not $p.HasExited) { Stop-Process -Id $p.Id -Force -ErrorAction SilentlyContinue }
    }
    try { [BloodLinkTest.Power]::SetThreadExecutionState([uint32]'0x80000000') | Out-Null } catch { }
    Write-Host "`nStopped. The test address no longer works."
}
