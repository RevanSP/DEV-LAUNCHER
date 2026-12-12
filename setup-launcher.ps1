# Memasang Dev Launcher: membuat Scheduled Task (hak Administrator tertinggi)
# yang menjalankan server launcher saat login Windows, lalu menyalakannya sekarang.
param([switch]$Remove)

$ErrorActionPreference = 'Stop'
$root     = $PSScriptRoot
$port     = 8765
$taskName = 'DevLauncherServer'

function Stop-Listener {
    Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue |
        ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
}

if ($Remove) {
    Stop-Listener
    Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue
    Write-Host 'Dev Launcher dihapus (task dan server dihentikan).'
    exit 0
}

# Cari php.exe
$php = 'C:\php\php.exe'
if (-not (Test-Path $php)) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) { $php = $cmd.Source } else { throw 'php.exe tidak ditemukan. Pastikan PHP ada di C:\php.' }
}

$vbs  = Join-Path $root 'run-hidden.vbs'
$user = [Security.Principal.WindowsIdentity]::GetCurrent().Name

$action    = New-ScheduledTaskAction -Execute 'wscript.exe' -Argument ('"{0}" "{1}"' -f $vbs, $php)
$trigger   = New-ScheduledTaskTrigger -AtLogOn -User $user
$principal = New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Highest
$settings  = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit ([TimeSpan]::Zero)

Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger `
    -Principal $principal -Settings $settings -Force | Out-Null
Write-Host "Task terpasang: $taskName"

# Mulai ulang server sekarang
Stop-Listener
Start-ScheduledTask -TaskName $taskName
Start-Sleep -Seconds 2

try {
    $r = Invoke-WebRequest -Uri "http://127.0.0.1:$port/api.php?action=status" `
         -Headers @{ 'X-Launcher' = '1' } -UseBasicParsing -TimeoutSec 5
    Write-Host "Server launcher berjalan: http://127.0.0.1:$port"
    Write-Host $r.Content
    Start-Process "http://127.0.0.1:$port"
} catch {
    Write-Warning "Server belum merespons di port $port. Cek apakah port dipakai program lain."
}

Write-Host ''
Write-Host 'Selesai. Buka http://127.0.0.1:8765 di Chrome/Edge lalu pilih "Pasang sebagai aplikasi".'
Write-Host 'Jangan pindahkan folder ini. Jika dipindah, jalankan setup-launcher.bat lagi.'
