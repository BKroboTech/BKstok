<?php

namespace App\Models;

use Illuminate\Support\Facades\Process;

final class UploadScan
{
    public static function check(string $bytes): void
    {
        $binary = config('services.clamscan');
        if (blank($binary) && app()->environment(['local', 'testing'])) {
            return;
        }
        $unavailable = 'Dosya güvenlik taraması tamamlanamadı.';
        abort_unless(is_string($binary) && filled($binary), 503, $unavailable);
        try {
            $result = Process::timeout(15)->input($bytes)->run([
                $binary, '--no-summary', '--stdout', '--alert-exceeds-max=yes', '-',
            ]);
        } catch (\Throwable) {
            abort(503, $unavailable);
        }
        abort_if($result->exitCode() === 1, 422, 'Dosya güvenlik taramasından geçemedi.');
        abort_unless($result->successful() && trim($result->output()) === 'stdin: OK', 503, $unavailable);
    }
}
