# BloodLink: start the public site (composer public) by itself when you sign in to Windows.
#
#     powershell -ExecutionPolicy Bypass -File deploy\laptop\autostart.ps1 -Install     turn it on
#     powershell -ExecutionPolicy Bypass -File deploy\laptop\autostart.ps1 -Uninstall   turn it off
#     powershell -ExecutionPolicy Bypass -File deploy\laptop\autostart.ps1 -Status      is it on?
#
# -Install adds a task to Windows Task Scheduler for your account only (no administrator rights).
# A minute after you sign in, it opens a minimized "BloodLink" window that waits for MySQL and
# Tailscale, then runs start-public.ps1 from the folder this file is in. If the site stops by
# itself (a crash, the network dropping), it is started again after 30 seconds, up to 5 times in
# a row. Stop it with Ctrl+C in that window, not by closing it: closing skips the clean-up and
# leaves the web server holding port 8000 until you sign out.
#
# MySQL (XAMPP's "mysql" service) and Tailscale are Windows services that start on boot already.
# Log: storage\logs\autostart.log. Guide: docs/LAPTOP-HOSTING.md, "Start it when you sign in".

param(
    [switch] $Install,
    [switch] $Uninstall,
    [switch] $Status
)

$ErrorActionPreference = 'Stop'
$taskName = 'BloodLink public site'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$self = Join-Path $PSScriptRoot 'autostart.ps1'

if ($Install) {
    $action = New-ScheduledTaskAction -Execute 'powershell.exe' -WorkingDirectory $root `
        -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Minimized -File `"$self`""
    $trigger = New-ScheduledTaskTrigger -AtLogOn -User "$env:USERDOMAIN\$env:USERNAME"
    $trigger.Delay = 'PT1M'   # let Wi-Fi, MySQL and Tailscale come up first
    $settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries `
        -ExecutionTimeLimit ([TimeSpan]::Zero) -MultipleInstances IgnoreNew -StartWhenAvailable
    $principal = New-ScheduledTaskPrincipal -UserId "$env:USERDOMAIN\$env:USERNAME" -LogonType Interactive -RunLevel Limited
    Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Settings $settings `
        -Principal $principal -Description "Runs BloodLink's composer public from $root when you sign in." -Force | Out-Null
    Write-Host "On. BloodLink will start from $root a minute after you sign in."
    Write-Host "To start it now without signing out:  Start-ScheduledTask -TaskName '$taskName'"
    exit 0
}

if ($Uninstall) {
    if (Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue) {
        Unregister-ScheduledTask -TaskName $taskName -Confirm:$false
        Write-Host 'Off. BloodLink no longer starts when you sign in. A copy running now keeps running until you stop it.'
    } else {
        Write-Host 'It was not on.'
    }
    exit 0
}

if ($Status) {
    $task = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
    if (-not $task) { Write-Host 'Off.'; exit 0 }
    $info = $task | Get-ScheduledTaskInfo
    Write-Host "On, from: $($task.Actions[0].WorkingDirectory)"
    Write-Host "State: $($task.State). Last started: $($info.LastRunTime)."
    exit 0
}

# ---------------------------------------------------------------------------------------------
# Run by the task: wait for what the site needs, then keep start-public.ps1 running.
# ---------------------------------------------------------------------------------------------
$Host.UI.RawUI.WindowTitle = 'BloodLink (Ctrl+C to stop)'
$log = Join-Path $root 'storage\logs\autostart.log'
Start-Transcript -Path $log -Append | Out-Null

function Test-Port([int] $port) {
    $client = New-Object Net.Sockets.TcpClient
    try { $client.ConnectAsync('127.0.0.1', $port).Wait(1000) -and $client.Connected } catch { $false } finally { $client.Dispose() }
}
function Test-Tailscale {
    $exe = "$env:ProgramFiles\Tailscale\tailscale.exe"
    if (-not (Test-Path $exe)) { return $true }   # not installed: start-public uses Cloudflare instead
    try { (& $exe status --json 2>$null | ConvertFrom-Json).BackendState -eq 'Running' } catch { $false }
}

Write-Host "$(Get-Date -Format s)  Waiting for MySQL and Tailscale..."
for ($i = 0; $i -lt 90 -and -not ((Test-Port 3306) -and (Test-Tailscale)); $i++) { Start-Sleep -Seconds 2 }
if (-not (Test-Port 3306)) { Write-Host 'MySQL is not answering on port 3306; trying anyway (start-public says what is wrong).' -ForegroundColor Yellow }
if (-not (Test-Tailscale)) { Write-Host 'Tailscale is not signed in; the site will get a random Cloudflare address instead.' -ForegroundColor Yellow }

$tries = 0
while ($true) {
    $tries++
    $started = Get-Date
    Write-Host "$(Get-Date -Format s)  Starting composer public (try $tries)."
    try { & (Join-Path $PSScriptRoot 'start-public.ps1') } catch { Write-Host "Error: $_" -ForegroundColor Red }
    Write-Host "$(Get-Date -Format s)  composer public stopped (exit code $LASTEXITCODE)."

    # A run that lasted 10 minutes was working: count the next failure as the first again.
    if (((Get-Date) - $started).TotalMinutes -ge 10) { $tries = 0 }
    if ($tries -ge 5) {
        Write-Host 'It failed 5 times in a row; giving up. See storage\logs\autostart.log and the other logs there.' -ForegroundColor Red
        break
    }
    Write-Host 'Starting it again in 30 seconds (Ctrl+C to stop).'
    Start-Sleep -Seconds 30
}
Stop-Transcript | Out-Null
