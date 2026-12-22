<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\VaultSchedule;
use RuntimeException;
use Throwable;

final class RunVaultPlan extends Command
{
    protected $signature = 'bkstok:vault-due';

    protected $description = 'Vadesi gelen yerel envanter yedeklerini doğrulayarak oluşturur';

    public function handle(): int
    {
        $file = config('vault.plan_file');
        if (! $file) {
            $this->info('Otomatik yedekleme kapalı.');

            return 0;
        }
        try {
            $path = realpath($file);
            $root = realpath(base_path()).DIRECTORY_SEPARATOR;
            if (! $path || ! is_file($path) || strncasecmp($path, $root, strlen($root)) === 0 || filesize($path) > 1048576) {
                throw new RuntimeException;
            }
            $plans = json_decode(file_get_contents($path), true, 8, JSON_THROW_ON_ERROR);
            if (! is_array($plans) || ! array_is_list($plans) || ! $plans) {
                throw new RuntimeException;
            }
        } catch (Throwable) {
            $this->error('Harici yedek planı okunamadı.');

            return 1;
        }
        $failures = 0;
        $time = now();
        foreach ($plans as $plan) {
            try {
                VaultSchedule::run($plan, $time);
            } catch (Throwable) {
                $failures++;
            }
        }
        if ($failures) {
            $this->error("Başarısız yedek planı sayısı $failures");

            return 1;
        }

        return 0;
    }
}
