# Local XAMPP only. No elevation or saved password.
[CmdletBinding()]
param([ValidateSet('Install','Remove','Status')][string]$Action='Status')
$ErrorActionPreference='Stop'
$name='Camino al Reino - Kingdom Pulse local'
$worker=(Resolve-Path -LiteralPath (Join-Path $PSScriptRoot 'pulse.php')).Path
$php='C:\xampp\php\php-win.exe'
$arguments='"'+$worker+'" --local'
$current=Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue
if($current -and ($current.Actions[0].Execute -ne $php -or $current.Actions[0].Arguments -ne $arguments)){throw 'El nombre de tarea ya existe para otro programa.'}
if($Action -eq 'Remove'){
    if($current){Unregister-ScheduledTask -TaskName $name -Confirm:$false}
    return
}
if($Action -eq 'Install' -and !$current){
    if(!(Test-Path -LiteralPath $php)){throw 'No se encuentra PHP de XAMPP.'}
    $job=New-ScheduledTaskAction -Execute $php -Argument $arguments -WorkingDirectory $PSScriptRoot
    $trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 10)
    $options=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 9) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
    $user=New-ScheduledTaskPrincipal -UserId ([System.Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
    Register-ScheduledTask -TaskName $name -Action $job -Trigger $trigger -Settings $options -Principal $user -Description 'Avisos de la PWA local con permiso. Requiere MySQL y Apache de XAMPP.' | Out-Null
}
Get-ScheduledTaskInfo -TaskName $name -ErrorAction SilentlyContinue | Select-Object LastRunTime,LastTaskResult,NextRunTime
