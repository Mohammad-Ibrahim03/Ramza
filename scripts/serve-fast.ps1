param([ValidateRange(1024,65535)][int]$Port = 8011)
$ErrorActionPreference = 'Stop'
Push-Location (Join-Path $PSScriptRoot '../public')
try {
    $flags = @()
    if ((php -r "echo (int)extension_loaded('Zend OPcache');") -ne '1') {
        $flags += @('-d', 'zend_extension=php_opcache.dll')
    }
    php @flags -d opcache.enable_cli=1 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=0 -S "127.0.0.1:$Port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
} finally {
    Pop-Location
}
