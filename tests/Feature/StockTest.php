<?php

namespace Tests\Feature;

use App\Models\StockMath;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockTest extends TestCase
{
    use DatabaseTransactions;

    private string $url = '/api/workspaces/81/inventories/81/stock';

    private array $scope = ['workspace_id' => 81, 'inventory_id' => 81];

    private User $admin;

    private User $viewer;

    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bkstok_test', DB::connection()->getDatabaseName());
        $this->admin = User::factory()->create()->refresh();
        $this->viewer = User::factory()->create()->refresh();
        DB::table('workspaces')->insert(['id' => 81, 'name' => 'Test']);
        DB::table('inventories')->insert(['id' => 81, 'workspace_id' => 81, 'name' => 'Test']);
        foreach ([$this->admin, $this->viewer] as $user) {
            DB::table('workspace_members')->insert(['workspace_id' => 81, 'user_id' => $user->id]);
            DB::table('inventory_members')->insert($this->scope + ['user_id' => $user->id, 'role' => $user === $this->admin ? 'admin' : 'viewer']);
        }
        DB::table('categories')->insert($this->scope + ['id' => 81, 'name' => 'Test', 'tags' => '[]', 'fields' => '[]', 'icon' => 'Cpu', 'color' => '#0D70B0']);
        foreach ([81, 82, 83] as $id) {
            DB::table('locations')->insert($this->scope + ['id' => $id, 'name' => "R$id", 'kind' => 'Raf']);
        }
        $this->actingAs($this->admin);
        $this->id = $this->product('quantity', 'adet');
    }

    private function product(string $tracking, string $unit): int
    {
        return $this->postJson('/api/workspaces/81/inventories/81/products', ['name' => 'Test', 'category_id' => 81, 'kind' => 'consumable', 'tracking' => $tracking, 'unit' => $unit, 'status' => 'active', 'tags' => [], 'values' => [], 'custom' => [], 'location_ids' => [], 'request_id' => Str::uuid()->toString()])->assertOk()->json('id');
    }

    private function line(string $action, string $quantity = '1', array $extra = []): array
    {
        return $extra + ['action' => $action, 'product_id' => $this->id, 'location_id' => 81, 'quantity' => $quantity, 'reason' => 'Fixture'];
    }

    private function send(array ...$lines)
    {
        return $this->postJson($this->url, ['request_id' => Str::uuid()->toString(), 'lines' => $lines]);
    }

    public function test_overview_scopes_totals_and_hides_history(): void
    {
        $this->send($this->line('initial', '5'))->assertNoContent();
        $summary = $this->url.'?overview=1';
        $result = $this->getJson($summary)->assertOk()->assertJsonPath('products.0.totals.available', '5.0000')
            ->assertJsonPath('products.0.balances.0.location_id', 81)->assertJsonMissingPath('history')->assertJsonMissingPath('photos')
            ->assertJsonMissingPath('products.0.purchases')->assertJsonMissingPath('products.0.devices');
        $this->assertSame(1, array_sum($result->json('trend')));
        $this->getJson(str_replace('inventories/81', 'inventories/82', $summary))->assertNotFound();
        $this->actingAs($this->viewer);
        $this->getJson($summary)->assertJsonCount(0, 'products')->assertJsonCount(0, 'trend');
        foreach (['categories_access', 'locations_access'] as $table) {
            DB::table($table)->insert($this->scope + ['node_id' => 81, 'user_id' => $this->viewer->id]);
        }
        $this->getJson($summary)->assertJsonCount(1, 'products')->assertJsonCount(0, 'trend');
    }

    public function test_dashboard_payload_at_scale(): void
    {
        $scope = $this->scope;
        $template = (array) DB::table('products')->where($scope)->first();
        unset($template['id']);
        $products = [];
        for ($i = 2; $i <= 500; $i++) {
            $products[] = ['number' => $i, 'name' => "Fixture $i", 'uuid' => (string) Str::uuid()] + $template;
        }
        foreach (array_chunk($products, 100) as $batch) {
            DB::table('products')->insert($batch);
        }
        $number = 0;
        $month = now('Europe/Istanbul')->startOfMonth();
        foreach (DB::table('products')->where($scope)->pluck('id')->chunk(50) as $ids) {
            $balances = $moves = $requests = [];
            foreach ($ids as $id) {
                $row = $scope + ['product_id' => $id];
                $balances[] = $row + ['location_id' => 81, 'slot' => 'L81', 'available' => '4.0000'];
                for ($j = 0; $j < 4; $j++) {
                    $key = $scope + ['actor_id' => $this->admin->id, 'request_id' => (string) Str::uuid()];
                    $requests[] = $key + ['fingerprint' => hash('sha256', $key['request_id'])];
                    $moves[] = $row + $key + ['action' => 'in', 'number' => ++$number, 'quantity' => 1, 'unit' => 'adet', 'destination_id' => 81,
                        'destination_bucket' => 'available', 'destination_before' => $j, 'destination_after' => $j + 1, 'reason' => 'Fixture',
                        'created_at' => $month->copy()->subMonths([6, 5, 1, 0][$j])->toDateTimeString()];
                }
            }
            DB::table('stock_requests')->insert($requests);
            DB::table('stock_balances')->insert($balances);
            DB::table('stock_movements')->insert($moves);
        }
        foreach (['full' => '', 'overview' => '?overview=1'] as $name => $suffix) {
            $samples = [];
            $runs = getenv('BKSTOK_BENCHMARK') === '1' ? 11 : 1;
            for ($i = 0; $i < $runs; $i++) {
                $start = hrtime(true);
                $result = $this->getJson($this->url.$suffix)->assertOk();
                $samples[] = (hrtime(true) - $start) / 1e6;
            }
            $result->assertJsonCount(500, 'products');
            $sizes[$name] = strlen($result->getContent());
            if ($name === 'full') {
                $result->assertJsonCount(2000, 'history');
            } else {
                $this->assertSame(1500, array_sum($result->json('trend')));
                $this->assertSame(500, $result->json('trend.'.$month->format('Y-m')));
                $result->assertJsonPath('products.0.totals.available', '4.0000');
            }
            if ($runs > 1) {
                array_shift($samples);
                sort($samples);
                printf("%s %d bytes, median %.2f ms, max %.2f ms\n", $name, $sizes[$name], ($samples[4] + $samples[5]) / 2, max($samples));
            }
        }
        $this->assertLessThan($sizes['full'] / 2, $sizes['overview']);
    }

    public function test_move_stocked_box_keeps_all_balances_and_history(): void
    {
        $url = '/api/workspaces/81/inventories/81/locations';
        $box = ['name' => 'Deneme', 'kind' => 'Kutu'];
        $id = $this->postJson($url, $box + ['parent_id' => 81, 'request_id' => Str::uuid()->toString()])->assertOk()->json('id');
        $child = $this->postJson($url, ['name' => 'Alt', 'kind' => 'Göz', 'parent_id' => $id, 'request_id' => Str::uuid()->toString()])->assertOk()->json('id');
        $this->send($this->line('in', '6', ['location_id' => $id]), $this->line('in', '4', ['location_id' => $child]))->assertNoContent();
        $before = $this->getJson($this->url)->assertOk()->json();
        $move = $box + ['action' => 'save', 'parent_id' => 82, 'request_id' => Str::uuid()->toString()];
        $this->actingAs($this->viewer)->patchJson("$url/$id", $move)->assertForbidden();
        $this->actingAs($this->admin)->patchJson("$url/$id", $move)->assertOk();
        $this->patchJson("$url/$id", $move)->assertOk();
        $after = $this->getJson($this->url)->assertOk()->assertJsonPath('products.0.totals.owned', '10.0000')->json();
        $this->assertSame('R81 / K01 · Deneme / Alt', collect($before['locations'])->firstWhere('id', $child)['path']);
        $this->assertSame('R82 / K01 · Deneme / Alt', collect($after['locations'])->firstWhere('id', $child)['path']);
        $this->assertSame($before['products'][0]['balances'], $after['products'][0]['balances']);
        $this->assertSame($before['history'], $after['history']);
    }

    public function test_purchase_becomes_stock_once_for_matching_product_and_quantity(): void
    {
        $url = '/api/workspaces/81/inventories/81/products/'.$this->id;
        $purchase = ['action' => 'purchase', 'version' => 1, 'purchased_on' => '2026-01-02', 'quantity' => '12', 'unit_price' => '0.1234', 'supplier' => 'Test', 'currency' => 'TRY', 'request_id' => Str::uuid()->toString()];
        $this->patchJson($url, $purchase)->assertOk();
        $id = $this->getJson($url)->assertOk()->json('purchases.0.id');
        $this->getJson($this->url)->assertJsonPath('products.0.purchases.0.id', $id)->assertJsonCount(0, 'history');
        $line = $this->line('purchase', '12', ['purchase_id' => $id]);
        $this->send(['quantity' => '11'] + $line)->assertUnprocessable();
        $req = ['request_id' => Str::uuid()->toString(), 'lines' => [$line]];
        $this->postJson($this->url, $req)->assertNoContent();
        $this->postJson($this->url, $req)->assertNoContent();
        $this->send($line)->assertConflict();
        $this->getJson($this->url)->assertOk()->assertJsonCount(0, 'products.0.purchases')->assertJsonCount(1, 'history')->assertJsonPath('products.0.totals.owned', '12.0000');
        $this->assertDatabaseHas('stock_movements', $this->scope + ['product_id' => $this->id, 'purchase_id' => $id]);
    }

    public function test_transfer_retry_atomic_batch_and_reversal(): void
    {
        $this->send($this->line('initial', '100'), $this->line('in', '50', ['location_id' => 82]))->assertNoContent();
        $req = ['request_id' => Str::uuid()->toString(), 'lines' => [$this->line('transfer', '30', ['destination_id' => 82])]];
        $this->postJson($this->url, $req)->assertNoContent();
        $this->postJson($this->url, $req)->assertNoContent();
        $req['lines'][0]['quantity'] = '31';
        $this->postJson($this->url, $req)->assertConflict();
        $res = $this->getJson($this->url)->assertOk()->assertJsonPath('products.0.totals.owned', '150.0000')->assertJsonCount(3, 'history');
        $id = $res->json('history.0.id');
        $this->assertDatabaseHas('stock_balances', $this->scope + ['location_id' => 81, 'available' => 70]);
        $this->assertDatabaseHas('stock_balances', $this->scope + ['location_id' => 82, 'available' => 80]);
        $this->send($this->line('transfer', '70', ['destination_id' => 83]), $this->line('out', '1'))->assertUnprocessable();
        $this->assertDatabaseCount('stock_movements', 3);
        $this->send($this->line('reverse', '1', ['movement_id' => $id]))->assertNoContent();
        $this->send($this->line('reverse', '1', ['movement_id' => $id]))->assertConflict();
        $this->assertDatabaseHas('stock_balances', $this->scope + ['location_id' => 81, 'available' => 100]);
        $this->patchJson('/api/workspaces/81/inventories/81/products/'.$this->id, ['request_id' => Str::uuid()->toString(), 'action' => 'archive', 'version' => 5])->assertUnprocessable();
    }

    public function test_exact_measure_and_rules(): void
    {
        $this->id = $this->product('measure', 'm');
        $this->send($this->line('in', '25'), $this->line('out', '150', ['unit' => 'cm']))->assertNoContent();
        $this->send($this->line('out', '0.0001', ['unit' => 'mm']))->assertUnprocessable();
        $this->send($this->line('in', '2', ['unit' => 'kg']))->assertUnprocessable();
        $this->send($this->line('rules', '1', ['minimum' => '10', 'critical' => '15']))->assertUnprocessable();
        $this->send($this->line('rules', '1', ['minimum' => '24', 'critical' => '20', 'target' => '30', 'maximum' => '40', 'pack_size' => '2.5']))->assertNoContent();
        $this->assertDatabaseHas('stock_balances', $this->scope + ['product_id' => $this->id, 'available' => '23.5000']);
        $item = collect($this->getJson($this->url)->assertOk()->json('products'))->firstWhere('id', $this->id);
        $this->assertSame('low', $item['totals']['level']);
        $this->assertSame('6.5000', $item['totals']['need']);
        $this->send($this->line('in', '2', ['unit' => '@pack']))->assertNoContent();
        $this->assertDatabaseHas('stock_balances', $this->scope + ['product_id' => $this->id, 'available' => '28.5000']);
    }

    public function test_count_cutoff_and_intervening_movements(): void
    {
        $this->send($this->line('in', '10'))->assertNoContent();
        $this->send($this->line('count', '8', ['cutoff' => 0]))->assertConflict();
        $this->send($this->line('count', '8', ['cutoff' => 1]))->assertNoContent();
        $id = $this->getJson($this->url)->assertJsonPath('counts.0.difference', '-2.0000')->json('counts.0.id');
        $this->send($this->line('in', '5'))->assertNoContent();
        $this->send($this->line('approve', '1', ['count_id' => $id]))->assertNoContent();
        $this->send($this->line('approve', '1', ['count_id' => $id]))->assertConflict();
        $this->getJson($this->url)->assertJsonPath('products.0.totals.available', '13.0000');
    }

    public function test_viewer_and_operator_scope(): void
    {
        $this->send($this->line('in', '1.5'))->assertUnprocessable();
        $this->send($this->line('in', '4'))->assertNoContent();
        $this->actingAs($this->viewer);
        $this->getJson($this->url)->assertJsonCount(0, 'products');
        $this->send($this->line('out'))->assertForbidden();
        $member = $this->scope + ['user_id' => $this->viewer->id];
        foreach (['categories_access', 'locations_access'] as $table) {
            DB::table($table)->insert($member + ['node_id' => 81]);
        }
        $this->getJson($this->url)->assertJsonCount(1, 'products')->assertJsonCount(0, 'history');
        DB::table('inventory_members')->where($member)->update(['role' => 'operator', 'abilities' => '["stock.transfer"]']);
        $this->send($this->line('transfer', '1', ['destination_id' => 82]))->assertNotFound();
        $this->send($this->line('reverse', '1', ['movement_id' => 1]))->assertForbidden();
        $this->getJson('/api/workspaces/82/inventories/81/stock')->assertNotFound();
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_serial_transfer_and_repair(): void
    {
        $this->id = $this->product('individual', 'adet');
        $this->patchJson('/api/workspaces/81/inventories/81/products/'.$this->id, ['action' => 'device', 'version' => 1, 'location_id' => 81, 'physical' => 'new', 'working' => 'working', 'serial' => 'FIX', 'request_id' => Str::uuid()->toString()])->assertOk();
        $id = DB::table('product_instances')->where($this->scope)->value('id');
        $d = ['device_id' => $id];
        $this->send($this->line('in', '1', $d))->assertNoContent();
        $this->send($this->line('in', '1', $d + ['location_id' => 82]))->assertUnprocessable();
        $this->send($this->line('transfer', '1', $d + ['destination_id' => 82]))->assertNoContent();
        $this->assertDatabaseHas('product_instances', ['id' => $id, 'location_id' => 82]);
        $this->send($this->line('fault', '1', $d + ['location_id' => 82]))->assertNoContent();
        $this->assertDatabaseHas('stock_balances', ['device_id' => $id, 'available' => 0, 'faulty' => 1]);
        $this->send($this->line('repair', '1', $d + ['location_id' => 82]))->assertNoContent();
        $this->assertDatabaseHas('stock_balances', ['device_id' => $id, 'available' => 1, 'faulty' => 0]);
        $summary = StockMath::totals([(object) ['available' => 65, 'faulty' => 5, 'loaned' => 10, 'reserved' => 20]], null);
        $this->assertSame('100.0000', $summary['owned']);
        $this->assertSame('90.0000', $summary['physical']);
    }

    public function test_project_loan_balances_and_reversal(): void
    {
        $this->send($this->line('project'), $this->line('in', '100'))->assertNoContent();
        $project = DB::table('projects')->where($this->scope)->value('id');
        $this->send($this->line('reserve', '20', ['project_id' => $project]), $this->line('lend', '10', ['borrower' => 'Fixture', 'due_on' => '2026-12-01']), $this->line('fault', '5'))->assertNoContent();
        $this->getJson($this->url)->assertJsonPath('products.0.totals.available', '65.0000')->assertJsonPath('products.0.totals.physical', '90.0000')->assertJsonPath('products.0.totals.owned', '100.0000');
        $ids = DB::table('stock_assignments')->where($this->scope)->pluck('id', 'kind');
        $r = ['assignment_id' => $ids['reserve']];
        $l = ['assignment_id' => $ids['lend']];
        $this->send($this->line('return', '1', $r))->assertUnprocessable();
        $this->send($this->line('return', '2', $l + ['location_id' => 82]))->assertUnprocessable();
        $this->send($this->line('return', '4', $l + ['bucket' => 'faulty']))->assertNoContent();
        $this->send($this->line('return', '7', $l))->assertUnprocessable();
        $this->send($this->line('return', '6', $l), $this->line('use_reserved', '8', $r), $this->line('release', '12', $r))->assertNoContent();
        $this->getJson($this->url)->assertJsonPath('products.0.totals.available', '83.0000')->assertJsonPath('products.0.totals.owned', '92.0000')->assertJsonPath('products.0.totals.faulty', '9.0000');
        $m = DB::table('stock_movements')->where($this->scope)->where('action', 'return')->max('id');
        $this->send($this->line('reverse', '1', ['movement_id' => $m]))->assertNoContent();
        $this->assertDatabaseHas('stock_assignments', $this->scope + ['id' => $ids['lend'], 'remaining' => 6]);
        $this->send($this->line('reverse', '1', ['movement_id' => $m]))->assertConflict();
        $this->send($this->line('return', '6', $l))->assertNoContent();
        $this->assertDatabaseHas('stock_assignments', $this->scope + ['id' => $ids['lend'], 'remaining' => 0]);
    }

    public function test_serial_asset_assignment_and_reversal(): void
    {
        $this->id = $this->postJson('/api/workspaces/81/inventories/81/products', ['name' => 'Meter', 'category_id' => 81, 'kind' => 'asset', 'tracking' => 'individual', 'unit' => 'adet', 'status' => 'active', 'tags' => [], 'values' => [], 'custom' => [], 'location_ids' => [], 'request_id' => (string) Str::uuid()])->assertOk()->json('id');
        $this->patchJson('/api/workspaces/81/inventories/81/products/'.$this->id, ['action' => 'device', 'version' => 1, 'location_id' => 81, 'physical' => 'new', 'working' => 'working', 'serial' => 'Synthetic', 'request_id' => (string) Str::uuid()])->assertOk();
        $d = ['device_id' => DB::table('product_instances')->where($this->scope)->value('id')];
        $this->send($this->line('project'), $this->line('in', '1', $d))->assertNoContent();
        $p = DB::table('projects')->where($this->scope)->value('id');
        $this->send($this->line('reserve', '1', $d + ['project_id' => $p]))->assertNoContent();
        $r = ['assignment_id' => DB::table('stock_assignments')->where($this->scope)->value('id')];
        $this->send($this->line('use_reserved', '1', $r))->assertUnprocessable();
        $this->send($this->line('release', '1', $r))->assertNoContent();
        $this->send($this->line('lend', '1', $d + ['borrower' => 'Fixture', 'due_on' => '2027-02-01']))->assertNoContent();
        $m = DB::table('stock_movements')->where($this->scope)->where('action', 'lend')->value('id');
        $this->send($this->line('reverse', '1', ['movement_id' => $m]))->assertNoContent();
        $this->assertDatabaseHas('stock_assignments', $this->scope + ['kind' => 'lend', 'voided' => 1, 'remaining' => 0]);
        $this->assertDatabaseHas('stock_balances', $this->scope + $d + ['available' => 1, 'reserved' => 0, 'loaned' => 0]);
    }

    public function test_assignment_security_service_and_retry(): void
    {
        $this->send($this->line('in', '3'))->assertNoContent();
        $this->send($this->line('reserve', '1', ['project_id' => 999999]))->assertNotFound();
        $this->send($this->line('lend', '1'))->assertUnprocessable();
        $line = $this->line('lend', '3', ['borrower' => 'Fixture', 'due_on' => '2027-01-01']);
        $req = ['request_id' => (string) Str::uuid(), 'lines' => [$line]];
        $this->postJson($this->url, $req)->assertNoContent();
        $this->postJson($this->url, $req)->assertNoContent();
        $this->send($line)->assertUnprocessable();
        $this->assertDatabaseCount('stock_assignments', 1);
        $dates = ['performed_on' => '2025-01-01', 'due_on' => '2027-02-01'];
        $this->send($this->line('calibration', '1', $dates), $this->line('maintenance', '1', $dates))->assertNoContent();
        $this->getJson($this->url)->assertJsonCount(2, 'services')->assertJsonPath('products.0.totals.loaned', '3.0000');
        $this->assertDatabaseCount('stock_movements', 2);
        $this->actingAs($this->viewer);
        $this->send($line)->assertForbidden();
        $this->getJson($this->url)->assertJsonMissingPath('assignments')->assertJsonMissingPath('services');
    }
}
