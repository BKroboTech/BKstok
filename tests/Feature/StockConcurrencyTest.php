<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class StockConcurrencyTest extends TestCase
{
    public function test_two_operators_cannot_spend_the_last_unit_twice(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('bkstok_test', DB::connection()->getDatabaseName());
        $this->assertSame(0, DB::transactionLevel());
        $workspace = DB::table('workspaces')->insertGetId(['name' => 'Stock race fixture']);
        $inventory = DB::table('inventories')->insertGetId(['workspace_id' => $workspace, 'name' => 'Stock race fixture']);
        $scope = ['workspace_id' => $workspace, 'inventory_id' => $inventory];
        $users = User::factory()->count(2)->create()->each->refresh();
        $worker = null;
        try {
            foreach ($users as $user) {
                DB::table('workspace_members')->insert(['workspace_id' => $workspace, 'user_id' => $user->id]);
                DB::table('inventory_members')->insert($scope + ['user_id' => $user->id, 'role' => 'operator', 'abilities' => '["stock.in","stock.out"]']);
            }
            $cat = DB::table('categories')->insertGetId($scope + ['name' => 'Test', 'tags' => '[]', 'fields' => '[]', 'icon' => 'Cpu', 'color' => '#0D70B0']);
            $loc = DB::table('locations')->insertGetId($scope + ['name' => 'Test', 'kind' => 'Raf']);
            foreach ($users as $user) {
                foreach (['categories_access' => $cat, 'locations_access' => $loc] as $table => $node) {
                    DB::table($table)->insert($scope + ['node_id' => $node, 'user_id' => $user->id]);
                }
            }
            $id = DB::table('products')->insertGetId($scope + ['category_id' => $cat, 'number' => 1, 'uuid' => Str::uuid()->toString(), 'name' => 'Fixture',
                'tracking' => 'quantity', 'unit' => 'adet', 'kind' => 'asset', 'status' => 'active', 'tags' => '[]', 'attributes' => '[]', 'created_by' => $users[0]->id]);
            $url = "/api/workspaces/$workspace/inventories/$inventory/stock";
            $payload = fn ($action) => ['request_id' => Str::uuid()->toString(), 'lines' => [['action' => $action, 'product_id' => $id, 'location_id' => $loc, 'quantity' => '1', 'reason' => 'Fixture']]];
            $this->actingAs($users[0])->postJson($url, $payload('in'))->assertNoContent();

            // Keep the first debit uncommitted while a second PHP connection tries to spend it.
            DB::beginTransaction();
            $this->postJson($url, $payload('out'))->assertNoContent();
            $worker = new Process([PHP_BINARY, base_path('tests/stock-worker.php'), '--env=testing'], base_path(), ['APP_ENV' => 'testing'], json_encode([$workspace, $inventory, $users[1]->id, $payload('out')]), 15);
            $worker->start();
            $this->assertTrue($worker->waitUntil(fn ($type, $output) => str_contains($output, 'ready')), $worker->getErrorOutput());
            usleep(250000);
            $this->assertTrue($worker->isRunning());
            DB::commit();
            $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
            $this->assertStringContainsString('rejected', $worker->getOutput());
            $this->assertSame(2, DB::table('stock_movements')->where($scope)->count());
            $this->assertSame('0.0000', DB::table('stock_balances')->where($scope)->value('available'));
        } finally {
            if (DB::transactionLevel()) {
                DB::rollBack();
            }
            if ($worker?->isRunning()) {
                $worker->stop();
            }
            // Only tear down this test's freshly allocated workspace.
            foreach (['stock_movements', 'stock_balances', 'stock_requests', 'product_locations', 'products', 'categories_access', 'locations_access', 'locations', 'categories', 'inventory_members'] as $table) {
                DB::table($table)->where($scope)->delete();
            }
            DB::table('workspace_members')->where('workspace_id', $workspace)->delete();
            DB::table('inventories')->where('workspace_id', $workspace)->where('id', $inventory)->delete();
            DB::table('workspaces')->where('id', $workspace)->delete();
            User::whereIn('id', $users->modelKeys())->delete();
        }
    }
}
