<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StructureController;
use App\Http\Controllers\TableImportController;
use App\Http\Controllers\VaultController;
use App\Http\Middleware\PrivateSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware(PrivateSession::class)->group(function () {
    Route::view('/', 'app')->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware(['guest', 'throttle:5,1,login']);
    Route::post('/reset', [AccountController::class, 'reset'])->middleware('throttle:5,1,reset');

    Route::middleware('auth')->group(function () {
        Route::post('/tab/open', [\App\Models\DeviceTrust::class, 'open'])->name('tab.open');
        Route::post('/logout', function (Request $request) {
            \App\Models\DeviceTrust::forget($request);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson() ? response()->noContent() : redirect('/');
        })->name('logout');
        Route::get('/api/account', [AccountController::class, 'status'])->name('account.status');
        Route::post('/api/account', [AccountController::class, 'update'])->name('account.update')->middleware('throttle:8,1,account');
        Route::get('/api/inventories', [InventoryController::class, 'index']);
        Route::prefix('/api/workspaces/{workspace}/inventories/{inventory}')
            ->where(['workspace' => '[1-9][0-9]{0,17}', 'inventory' => '[1-9][0-9]{0,17}'])
            ->group(function () {
                Route::match(['get', 'post'], '/{resource}', [StructureController::class, 'handle'])->whereIn('resource', ['categories', 'locations']);
                Route::match(['get', 'patch'], '/{resource}/{node}', [StructureController::class, 'handle'])->whereIn('resource', ['categories', 'locations'])->where('node', '[1-9][0-9]{0,17}');
                Route::match(['get', 'post'], '/products', [ProductController::class, 'handle']);
                Route::match(['get', 'patch'], '/products/{product}', [ProductController::class, 'handle'])->where('product', '[1-9][0-9]{0,17}');
                Route::match(['get', 'post'], '/stock', [StockController::class, 'handle']);
                Route::post('/table-import', [TableImportController::class, 'handle'])->middleware('throttle:30,1,table-import');
                Route::get('/reports', [ReportController::class, 'handle'])->middleware('throttle:40,1,reports');
                Route::match(['get', 'post'], '/vault', [VaultController::class, 'handle'])->middleware('throttle:15,1,vault');
                Route::match(['get', 'post'], '/imports', [ImportController::class, 'handle']);
                Route::match(['get', 'post'], '/ai', [AiController::class, 'handle'])->middleware('throttle:30,1,ai');
                Route::match(['get', 'post'], '/media/{subject}/{record}/{file?}/{variant?}', [MediaController::class, 'handle'])->whereIn('subject', ['product', 'device', 'location'])->whereNumber('record')->whereUuid('file')->whereIn('variant', ['original', '256', '512', '1024', 'pdf']);
                Route::get('/', [InventoryController::class, 'show']);
                Route::patch('/', [InventoryController::class, 'rename']);
                Route::match(['get', 'post'], '/members', [MemberController::class, 'handle'])->middleware('throttle:60,1,members');
                Route::patch('/members/{member}', [MemberController::class, 'handle'])->whereNumber('member')->middleware('throttle:30,1,edit');
            });
    });
});
