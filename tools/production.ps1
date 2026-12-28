# Entrada local para Windows. La contraseña viaja por una tubería, nunca por argumentos.
[CmdletBinding()]
param(
    [switch]$Publish,
    [Parameter(Position=0, ValueFromRemainingArguments=$true)]
    [string[]]$Files
)
$ErrorActionPreference = 'Stop'
$profileFile = Join-Path $env:LOCALAPPDATA 'CaminoAlReino\infinityfree.credential.xml'
if (!(Test-Path -LiteralPath $profileFile)) { throw 'Falta el perfil FTPS local. Consulta docs/RELEASES.md.' }
if ($Publish -and !$Files) { throw 'Indica los archivos autorizados para publicar.' }
$client = Join-Path $PSScriptRoot 'production_ftps.py'
$python = (Get-Command python.exe -CommandType Application | Select-Object -First 1).Source
$options = @('-I', '-X', 'utf8', $client)
if ($Publish) { $options += '--publish' }
$options += '--'
$options += @($Files | Where-Object { $_ })
$OutputEncoding = [Text.UTF8Encoding]::new($false)
$credential = Import-Clixml -LiteralPath $profileFile
if ($credential -isnot [PSCredential] -or $credential.UserName -notmatch '^if0_[0-9]+$') {
    throw 'Perfil FTPS inválido.'
}
try {
    @($credential.UserName, $credential.GetNetworkCredential().Password) | & $python @options
    if ($LASTEXITCODE -ne 0) { throw 'Proceso detenido. Revisa el informe antes de continuar.' }
} finally {
    $credential.Password.Dispose()
}
