<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path=DB::connection()->getDatabaseName();
if(!app()->environment('local') || app()->configurationIsCached() || config('database.default')!=='sqlite'
    || realpath(dirname($path))!==realpath(base_path('.tools'))
    || !preg_match('/^browser-[a-f0-9]{32}\.sqlite$/D',basename($path))
    || !is_file($path) || filesize($path)!==0 || !getenv('FIXTURE_PASSWORD')) exit(1);

if(Artisan::call('migrate')!==0) throw new RuntimeException(Artisan::output());
$user=User::factory()->create(['username'=>'fixtureadmin','password'=>getenv('FIXTURE_PASSWORD')]);
DB::table('workspaces')->insert(['id'=>1,'name'=>'Test']);
DB::table('workspace_members')->insert(['workspace_id'=>1,'user_id'=>$user->id]);
DB::table('inventories')->insert(['id'=>1,'workspace_id'=>1,'name'=>'Deneme']);
DB::table('inventory_members')->insert(['workspace_id'=>1,'inventory_id'=>1,'user_id'=>$user->id,'role'=>'admin']);
