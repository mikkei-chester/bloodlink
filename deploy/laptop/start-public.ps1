# BloodLink: open this laptop's copy to the internet through a free Cloudflare quick tunnel.
#
#     composer public                (or: powershell -ExecutionPolicy Bypass -File deploy\laptop\start-public.ps1)
#     composer public -- -SkipBuild  (pages already built with npm run build)
#
# No account and no card: Cloudflare gives a random https://....trycloudflare.com address that
# changes every time this starts. The site is up only while this window is open, the laptop is
# awake and online, and MySQL is running in XAMPP. Press Ctrl+C to stop everything.
#
# It starts four things and stops them together: the tunnel, the web server, the queue worker
# (emails, stock alerts) and the scheduler (expiry and reminder jobs). Public-safe settings are
# applied to these processes only; .env is never changed:
#   APP_URL = the tunnel address   APP_DEBUG = false   TRUSTED_PROXIES = *   secure cookies
# Mail settings, and anything else for public use, go in .env.public (copy .env.public.example).
#
# Guide: docs/LAPTOP-HOSTING.md

param(
    [int] $Port = 8000,
    [switch] $SkipBuild
)

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
Set-Location $root

function Step($text) { Write-Host "`n==> $text" -ForegroundColor Green }
function Fail($text) { Write-Host "`n!!  $text" -ForegroundColor Red; exit 1 }

# ---------------------------------------------------------------------------------------------
Step 'Checking what is needed'
# ---------------------------------------------------------------------------------------------
if (-not (Get-Command cloudflared -ErrorAction SilentlyContinue)) {
    Fail "cloudflared is not installed. Run:  winget install --id Cloudflare.cloudflared   then open a new terminal."
}
if (-not (Get-Command php -ErrorAction SilentlyContinue)) { Fail 'php is not on PATH.' }
if (-not (Test-Path '.env')) { Fail 'There is no .env file. Run composer setup first.' }

$busy = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
if ($busy) { Fail "Port $Port is already in use (is composer dev or php artisan serve running?). Stop it first, or pass -Port 8010." }

# Settings for public visitors. Process-level variables win over .env (Laravel never overwrites them).
$public = @{
    APP_DEBUG             = 'false'   # error pages must never show code, queries or passwords
    LOG_LEVEL             = 'warning'
    TRUSTED_PROXIES       = '*'       # the tunnel is the only way in: the web server listens on 127.0.0.1
    SESSION_SECURE_COOKIE = 'true'
}
if (Test-Path '.env.public') {
    foreach ($line in Get-Content '.env.public') {
        if ($line -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)$') {
            $public[$Matches[1]] = $Matches[2].Trim().Trim('"').Trim("'")
        }
    }
    Write-Host 'Loaded .env.public.'
} else {
    Write-Host 'No .env.public: emails stay in storage/logs/laravel.log (see docs/LAPTOP-HOSTING.md to send real email).' -ForegroundColor Yellow
}
foreach ($key in $public.Keys) { Set-Item -Path "Env:$key" -Value $public[$key] }

# A cached config would ignore all of the above.
php artisan config:clear | Out-Null

php artisan migrate:status *> $null
if ($LASTEXITCODE -ne 0) { Fail 'Cannot reach the database. Start MySQL in the XAMPP Control Panel and try again.' }
$pending = php artisan migrate:status 2>$null | Select-String 'Pending'
if ($pending) {
    Write-Host "There are migrations that have not run. Run 'php artisan migrate' first if you want them." -ForegroundColor Yellow
}

# ---------------------------------------------------------------------------------------------
Step 'Front-end build'
# ---------------------------------------------------------------------------------------------
# public/hot makes every page load its CSS and JS from the Vite dev server on this laptop,
# which visitors cannot reach. It only exists while npm run dev is running.
if (Test-Path 'public\hot') { Remove-Item 'public\hot'; Write-Host 'Removed public\hot (left over from npm run dev).' }
if ($SkipBuild) {
    if (-not (Test-Path 'public\build\manifest.json')) { Fail 'public\build is missing: run without -SkipBuild.' }
    Write-Host 'Skipped (-SkipBuild).'
} else {
    npm run build
    if ($LASTEXITCODE -ne 0) { Fail 'npm run build failed.' }
}

$procs = @()
$logDir = Join-Path $root 'storage\logs'
try {
    # -----------------------------------------------------------------------------------------
    Step 'Opening the tunnel'
    # -----------------------------------------------------------------------------------------
    $tunnelLog = Join-Path $logDir 'tunnel.log'
    Remove-Item $tunnelLog -ErrorAction SilentlyContinue
    $procs += Start-Process cloudflared -PassThru -WindowStyle Hidden `
        -ArgumentList 'tunnel', '--no-autoupdate', '--url', "http://127.0.0.1:$Port" `
        -RedirectStandardError $tunnelLog -RedirectStandardOutput (Join-Path $logDir 'tunnel.out.log')

    $url = $null
    for ($i = 0; $i -lt 60 -and -not $url; $i++) {
        Start-Sleep -Seconds 1
        if ($procs[0].HasExited) { break }
        $hit = Select-String -Path $tunnelLog -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($hit) { $url = $hit.Matches[0].Value }
    }
    if (-not $url) { Fail "The tunnel did not start. Check your internet connection and storage\logs\tunnel.log." }
    $env:APP_URL = $url   # links in emails and queued jobs use this

    # -----------------------------------------------------------------------------------------
    Step 'Starting the site, queue worker and scheduler'
    # -----------------------------------------------------------------------------------------
    # PHP's own server, listening on this laptop only; artisan serve would drop the settings above.
    # Start-Process does not quote arguments, so a path with a space ("C:\Users\my pc") is quoted here.
    $router = Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    $procs += Start-Process php -PassThru -WindowStyle Hidden -WorkingDirectory (Join-Path $root 'public') `
        -ArgumentList '-S', "127.0.0.1:$Port", "`"$router`"" `
        -RedirectStandardError (Join-Path $logDir 'web.log') -RedirectStandardOutput (Join-Path $logDir 'web.out.log')
    $procs += Start-Process php -PassThru -WindowStyle Hidden `
        -ArgumentList 'artisan', 'queue:work', '--tries=3', '--timeout=60' `
        -RedirectStandardError (Join-Path $logDir 'worker.err.log') -RedirectStandardOutput (Join-Path $logDir 'worker.log')
    $procs += Start-Process php -PassThru -WindowStyle Hidden `
        -ArgumentList 'artisan', 'schedule:work' `
        -RedirectStandardError (Join-Path $logDir 'scheduler.err.log') -RedirectStandardOutput (Join-Path $logDir 'scheduler.log')

    # Keep the laptop awake (not the screen) while this runs; Windows forgets it when the script ends.
    Add-Type -Namespace BloodLink -Name Power -MemberDefinition '[DllImport("kernel32.dll")] public static extern uint SetThreadExecutionState(uint esFlags);'
    [BloodLink.Power]::SetThreadExecutionState([uint32]'0x80000001') | Out-Null   # ES_CONTINUOUS | ES_SYSTEM_REQUIRED

    # Wait until the site answers through the tunnel (new tunnel names take a few seconds to resolve).
    $ok = $false
    for ($i = 0; $i -lt 30 -and -not $ok; $i++) {
        Start-Sleep -Seconds 2
        try { $ok = (Invoke-WebRequest "$url/up" -UseBasicParsing -TimeoutSec 10).StatusCode -eq 200 } catch { }
    }

    Write-Host ''
    Write-Host '  BloodLink is online at:' -ForegroundColor Green
    Write-Host "     $url" -ForegroundColor Cyan
    if (-not $ok) { Write-Host '  (It did not answer yet; give it a minute, then open the address.)' -ForegroundColor Yellow }
    Write-Host ''
    Write-Host '  The address changes every time you start this. Keep this window open; Ctrl+C stops it.'
    Write-Host '  Logs: storage\logs\ (laravel.log, web.log, worker.log, scheduler.log, tunnel.log)'
    Write-Host ''

    # Stop when any part stops, so a half-working site is never left running.
    while (-not ($procs | Where-Object { $_.HasExited })) { Start-Sleep -Seconds 2 }
    $dead = $procs | Where-Object { $_.HasExited } | Select-Object -First 1
    Write-Host "`n!!  $($dead.ProcessName) stopped (exit code $($dead.ExitCode)); shutting everything down. See storage\logs\." -ForegroundColor Red
}
finally {
    foreach ($p in $procs) {
        if ($p -and -not $p.HasExited) { Stop-Process -Id $p.Id -Force -ErrorAction SilentlyContinue }
    }
    try { [BloodLink.Power]::SetThreadExecutionState([uint32]'0x80000000') | Out-Null } catch { }
    Write-Host "`nStopped. The public address no longer works."
}
