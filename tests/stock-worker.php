<?php

use App\Http\Controllers\StockController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'bkstok_test') {
    exit(1);
}
[$workspace,$inventory,$userId,$payload] = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$user = User::findOrFail($userId);
$request = Request::create('/stock', 'POST', $payload);
$request->setLaravelSession($app['session.store']);
$request->setUserResolver(fn () => $user);
fwrite(STDOUT, "ready\n");
fflush(STDOUT);
try {
    (new StockController)->handle($request, $workspace, $inventory);
    echo "accepted\n";
} catch (ValidationException $e) {
    if (! str_contains($e->errors()['structure'][0] ?? '', 'Yetersiz stok')) {
        throw $e;
    }
    echo "rejected\n";
}
