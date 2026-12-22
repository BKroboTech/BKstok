<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateDemo extends Command
{
    protected $signature = 'bkstok:demo {--admin}';

    protected $description = 'Yerel deneme hesabı oluşturur';

    public function handle(): int
    {
        if (! app()->environment('local') || DB::connection()->getDatabaseName() !== 'bkstok'
            || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
            $this->error('Bu işlem yalnızca yerel bkstok veritabanında kullanılabilir.');

            return 1;
        }

        $role = $this->option('admin') ? 'admin' : 'viewer';
        $username = $role === 'admin' ? 'demo-admin' : 'demo';
        if (User::query()->where('username', $username)->exists()) {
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

        return 0;
    }
}
