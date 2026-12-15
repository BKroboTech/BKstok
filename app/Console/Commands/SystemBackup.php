<?php

namespace App\Console\Commands;

use App\Models\SystemVault;
use App\Models\UpdateBackups;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class SystemBackup extends Command
{
    protected $signature = 'bkstok:system {operation : backup veya restore} {--archive=} {--target=} {--pre-update : Güncelleme öncesi yedek al ve son beş kopyayı denetle}';

    protected $description = 'Yalnız yerel sistem yöneticisi için şifreli tam veri arşivi ve boş MariaDB hedefine dönüş';

    public function handle(SystemVault $vault): int
    {
        $op = $this->argument('operation');
        $preUpdate = $this->option('pre-update');
        if ($preUpdate && $op !== 'backup') {
            $this->error('--pre-update yalnız backup ile kullanılabilir.');

            return 1;
        }
        $id = $this->option('archive');
        $target = $this->option('target');
        $config = config('database.connections.mysql');
        if (! app()->environment('local') || ! $this->input->isInteractive() || ! in_array($op, ['backup', 'restore'], true)
            || config('database.default') !== 'mysql' || $config['host'] !== '127.0.0.1' || $config['url'] || $config['unix_socket']
            || ($op === 'backup' && ! app()->isDownForMaintenance())
            || ($op === 'restore' && (! is_string($id) || ! Str::isUuid($id) || ! is_string($target) || ! preg_match('/^bkstok_restore_[a-f0-9]{16}$/D', $target) || $target === $config['database']))) {
            $this->error('Yerel ortam, bakım durumu veya hedef uygun değil.');

            return 1;
        }
        if (! $this->confirm($op === 'backup' ? 'Tüm çalışma alanları ve hesapların yedeği alınsın mı?' : "Arşiv ayrı $target veritabanına geri yüklensin mi?")) {
            return 1;
        }
        $success = false;
        try {
            $password = $this->secret('Ayrı arşiv parolası (24–256 bayt)', false);
            if (! is_string($password) || $password === config('app.key') || $password === $config['password']) {
                return 1;
            }
            if ($op === 'backup') {
                if ($password !== $this->secret('Parolayı tekrarlayın', false)) {
                    return 1;
                }
                $result = $vault->create($password);
                if ($preUpdate) {
                    $id = $result['id'];
                    $result['verified_archives'] = UpdateBackups::record($id);
                }
            } else {
                $config['database'] = $target;
                $config['username'] = $this->ask('Yalnız hedefe yetkili MariaDB kullanıcı adı');
                $config['password'] = $this->secret('Hedef MariaDB parolası', false);
                if (! $config['username'] || ! $config['password'] || $config['password'] === $password) {
                    return 1;
                }
                $result = $vault->restore($id, $password, DB::build($config));
            }
            $id = $result['id'];
            $success = true;
            $this->info(json_encode($result, JSON_THROW_ON_ERROR));

            return 0;
        } catch (Throwable) {
            if ($preUpdate && isset($result['id'])) {
                $this->error('Arşiv oluşturuldu ancak kayıt veya özet kontrolü başarısız. Güncellemeyi durdurun. Arşiv '.$result['id']);

                return 1;
            }
            $this->error('İşlem tamamlanamadı. Arşiv, anahtar, şema, disk ve hedefi kontrol edin.');

            return 1;
        } finally {
            $record = ['time' => now()->toIso8601String(), 'operation' => $preUpdate ? 'pre-update' : $op, 'archive' => $op === 'restore' ? $id : ($result['id'] ?? null), 'success' => $success, 'receipt' => $result['receipt'] ?? null];
            if (! Storage::disk('local')->append('system/events.jsonl', json_encode($record, JSON_THROW_ON_ERROR))) {
                $this->warn('Denetim kaydı yazılamadı.');
            }
        }
    }
}
