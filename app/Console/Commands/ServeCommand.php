<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as LaravelServeCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\ExecutableFinder;

#[AsCommand(name: 'serve')]
class ServeCommand extends LaravelServeCommand
{
    private function usesPool(InputInterface $input): bool
    {
        return PHP_OS_FAMILY === 'Windows' && app()->environment('local')
            && !$input->hasParameterOption(['--host', '--port', '--tries']);
    }

    protected function initialize(InputInterface $input, OutputInterface $output)
    {
        if ($this->usesPool($input)) {
            $input->setOption('no-reload', true);
        }
        parent::initialize($input, $output);
    }

    public function handle()
    {
        // Keep explicit Artisan host/port options available for isolated servers.
        if (!$this->usesPool($this->input)) {
            return parent::handle();
        }

        $node = (new ExecutableFinder)->find('node');
        if (!$node) {
            $this->error('Node.js is required for the local worker pool.');
            return self::FAILURE;
        }
        $octane = getenv('RAMZA_LEGACY_POOL') !== '1' && is_file(base_path('storage/app/private/octane-local/rr.exe'));
        $this->line($octane ? 'RAMZA | starting Octane and private Redis' : 'RAMZA | starting classic local pool');
        $command = [$node, base_path('scripts/serve-pool.cjs'), '8136', PHP_BINARY,
            extension_loaded('Zend OPcache') ? 'loaded' : 'load', (string) getmypid(),
            (string) config('marketplace.clamscan'), (string) config('session.cookie'),
            (string) config('marketplace.delivery_workers'),
            $octane ? 'octane' : 'legacy'];
        $pool = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, base_path());

        return is_resource($pool) ? proc_close($pool) : self::FAILURE;
    }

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
