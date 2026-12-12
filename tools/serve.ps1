param([int]$Port = 8080)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$phpExe = (Get-Command php -ErrorAction Stop).Source
$phpExtensions = Join-Path (Split-Path -Parent $phpExe) 'ext'
Push-Location -LiteralPath $projectRoot
try {
    $mysqlAlreadyLoaded = @(& $phpExe -m) -contains 'pdo_mysql'
    if (!$mysqlAlreadyLoaded -and (Test-Path -LiteralPath (Join-Path $phpExtensions 'php_pdo_mysql.dll'))) {
        & $phpExe -d "extension_dir=$phpExtensions" -d extension=pdo_mysql -S "127.0.0.1:$Port" -t public
    } else { & $phpExe -S "127.0.0.1:$Port" -t public }
} finally { Pop-Location }
