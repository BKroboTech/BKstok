<?php

use App\Models\User;
use App\Models\VaultSchedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('bkstok:demo {--admin}', function () {
    if (! app()->environment('local') || DB::connection()->getDatabaseName() !== 'bkstok'
        || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
        $this->error('Bu işlem yalnızca yerel bkstok veritabanında kullanılabilir.');

        return 1;
    }

    $role = $this->option('admin') ? 'admin' : 'viewer';
    $username = $role === 'admin' ? 'demo-admin' : 'demo';
    if (User::where('username', $username)->exists()) {
        $this->error('Demo hesabı zaten var. Mevcut kayıt değiştirilmedi.');

        return 1;
    }

    $password = Str::password(22, symbols: false);
    DB::transaction(function () use ($password, $username, $role) {
        $user = new User;
        $user->name = 'Demo';
        $user->username = $username;
        $user->email = $username.'@example.invalid';
        $user->password = $password;
        $user->save();
        $workspace = DB::table('workspaces')->insertGetId(['name' => 'Örnek çalışma alanı']);
        $membership = ['workspace_id' => $workspace, 'user_id' => $user->id];
        DB::table('workspace_members')->insert($membership);
        $inventory = DB::table('inventories')->insertGetId(['workspace_id' => $workspace, 'name' => 'Örnek envanter']);
        DB::table('inventory_members')->insert($membership + ['inventory_id' => $inventory, 'role' => $role]);
    });

    $this->info("Kullanıcı $username · Tek sefer gösterilen parola $password");
})->purpose('Yerel deneme hesabı oluşturur');

Artisan::command('bkstok:vault-due', function () {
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
})->purpose('Vadesi gelen yerel envanter yedeklerini doğrulayarak oluşturur');

Schedule::command('bkstok:vault-due')
    ->cron('0 3,4 * * *')->timezone('Europe/Istanbul')->withoutOverlapping(120);
