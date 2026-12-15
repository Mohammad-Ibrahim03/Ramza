<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as LaravelServeCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'serve')]
class ServeCommand extends LaravelServeCommand
{
    protected function serverCommand(): array
    {
        $command = parent::serverCommand();
        $options = [];

        if (!extension_loaded('Zend OPcache')) {
            $library = PHP_OS_FAMILY === 'Windows' ? 'php_opcache.dll' : 'opcache.so';
            if (!is_file(ini_get('extension_dir').DIRECTORY_SEPARATOR.$library)) {
                return $command;
            }
            $options = ['-d', 'zend_extension='.$library];
        }

        // Apply only to the development server. Recheck modified files on every request.
        array_splice($command, 1, 0, [
            ...$options,
            '-d', 'opcache.enable=1',
            '-d', 'opcache.enable_cli=1',
            '-d', 'opcache.validate_timestamps=1',
            '-d', 'opcache.revalidate_freq=0',
        ]);

        return $command;
    }
}
