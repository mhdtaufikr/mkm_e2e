$ErrorActionPreference = 'Stop'

Set-Location -LiteralPath $PSScriptRoot
& 'C:\xampp\php\php.exe' artisan schedule:run
exit $LASTEXITCODE
