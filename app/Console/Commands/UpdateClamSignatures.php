<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;

class UpdateClamSignatures extends Command
{
    protected $signature = 'ramza:clam-update';
    protected $description = 'Refresh the local ClamAV signatures using FreshClam';

    public function handle(): int
    {
        $scanner = config('marketplace.clamscan');
        if (!app()->isLocal() || !$scanner || !is_file($scanner)) {
            $this->error('Local ClamAV scanner is not configured.');
            return self::FAILURE;
        }
        $dir = dirname(realpath($scanner));
        $exe = $dir.DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'freshclam.exe' : 'freshclam');
        $config = $dir.DIRECTORY_SEPARATOR.'freshclam.conf';
        if (!Cache::add('clam:update:backoff', true, now()->addHour())) {
            $this->info('Update already checked or in progress.');
            return self::SUCCESS;
        }
        if (!is_file($exe) || !is_file($config)) {
            logger()->warning('Missing FreshClam executable or configuration');
            return self::FAILURE;
        }
        $process = new Process([$exe, '--config-file='.$config, '--stdout'], $dir);
        $process->setTimeout(900);
        $process->run();
        if (!$process->isSuccessful()) {
            logger()->warning('FreshClam update failed', ['exit' => $process->getExitCode()]);
            return self::FAILURE;
        }
        Cache::put('clam:update:backoff', true, now()->addHours(6));
        logger()->info('FreshClam signature check completed');
        $this->info('Signatures checked successfully.');
        return self::SUCCESS;
    }
}
