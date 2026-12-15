<?php

namespace Tests\Feature;

use App\Models\ReportFile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $viewer;

    private string $root = '/api/workspaces/91/inventories/91/';

    private string $url;

    private array $base = [
        'name' => 'Sentetik kablo', 'category_id' => 91, 'tracking' => 'measure', 'unit' => 'm', 'kind' => 'consumable',
        'status' => 'active', 'tags' => ['Test', 'Bakır'], 'notes' => 'Özel not', 'values' => ['length' => '4.2'],
        'custom' => [], 'location_ids' => [91], 'physical' => 'new', 'working' => 'untested',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bkstok_test', DB::connection()->getDatabaseName());
        $this->admin = User::factory()->create()->refresh();
        $this->viewer = User::factory()->create()->refresh();
        $this->url = $this->root.'products';
        foreach ([91, 92] as $id) {
            DB::table('workspaces')->insert(['id' => $id, 'name' => "Test $id"]);
            DB::table('inventories')->insert(['id' => $id, 'workspace_id' => $id, 'name' => "Test $id"]);
            $scope = ['workspace_id' => $id, 'inventory_id' => $id];
            foreach ([$this->admin, $this->viewer] as $user) {
                if ($id === 92 && $user === $this->viewer) {
                    continue;
                }
                DB::table('workspace_members')->insert(['workspace_id' => $id, 'user_id' => $user->id]);
                DB::table('inventory_members')->insert($scope + ['user_id' => $user->id, 'role' => $user === $this->admin ? 'admin' : 'viewer']);
            }
            DB::table('categories')->insert($scope + ['id' => $id, 'name' => 'Test', 'tags' => '[]', 'icon' => 'Cpu', 'color' => '#0D70B0',
                'fields' => '[{"key":"length","label":"Boy","type":"quantity","unit":"m"}]']);
            DB::table('locations')->insert($scope + ['id' => $id, 'kind' => 'Raf', 'name' => 'Test']);
        }
        $this->actingAs($this->admin);
    }

    private function key(): array
    {
        return ['request_id' => Str::uuid()->toString()];
    }

    private function createProduct(array $changes = []): string
    {
        $id = $this->postJson($this->url, $changes + $this->base + $this->key())->assertOk()->json('id');

        return $this->url.'/'.$id;
    }

    public function test_table_formats_preview_and_confirm(): void
    {
        $url = $this->root.'table-import';
        foreach (['csv', 'json', 'xlsx'] as $format) {
            $bytes = ReportFile::download($format, [['name' => "Fixture $format", 'category' => 'Test', 'unit' => 'm', 'owned' => '32.0000']])->getContent();
            $file = UploadedFile::fake()->createWithContent("items.$format", $bytes);
            $this->postJson($url, ['action' => 'inspect', 'file' => $file])->assertOk()->assertJsonPath('headers.0', 'name');
            $body = ['file' => $file, 'map' => ['name' => 0, 'category' => 1, 'unit' => 2], 'kind' => 'consumable'];
            $preview = $this->postJson($url, ['action' => 'preview'] + $body)->assertOk()->assertJsonCount(0, 'rows.0.errors');
            $confirm = ['action' => 'confirm', 'token' => $preview->json('token'), 'approved' => true] + $body;
            $this->postJson($url, ['approved' => false] + $confirm)->assertUnprocessable();
            $this->postJson($url, ['kind' => 'asset'] + $confirm)->assertConflict();
            $this->postJson($url, $confirm)->assertCreated()->assertJsonPath('created', 1);
            $this->postJson($url, $confirm)->assertConflict();
            $this->assertDatabaseHas('products', ['name' => "Fixture $format", 'status' => 'draft', 'tracking' => 'measure', 'category_id' => 91]);
        }
        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseCount('product_events', 3);
        $this->assertSame(3, DB::table('inventory_audit')->where('inventory_id', 91)->where('action', 'table_import')->count());
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_import_scope_errors_and_changed_file(): void
    {
        $url = $this->root.'table-import';
        $file = fn ($text) => UploadedFile::fake()->createWithContent('table.csv', "Kod,Ürün\n".$text);
        $body = ['action' => 'preview', 'kind' => 'asset', 'category_id' => 91, 'map' => ['name' => 1, 'barcode' => 0], 'file' => $file("001,Bir\n002,İki")];
        $this->actingAs($this->viewer)->postJson($url, $body)->assertForbidden();
        $this->actingAs($this->admin)->postJson($url, ['category_id' => 92] + $body)->assertOk()->assertJsonPath('token', null);
        $this->postJson($url, ['file' => $file("001,Bir\n001,İki\n003,")] + $body)->assertOk()->assertJsonPath('token', null)->assertJsonCount(1, 'rows.1.errors')->assertJsonCount(1, 'rows.2.errors');
        $token = $this->postJson($url, $body)->assertOk()->assertJsonPath('rows.0.item.barcode', '001')->json('token');
        $confirm = ['action' => 'confirm', 'approved' => true, 'token' => $token] + $body;
        $this->postJson($url, ['file' => $file('003,Üç')] + $confirm)->assertConflict();
        $this->postJson('/api/workspaces/92/inventories/92/table-import', ['category_id' => 92] + $confirm)->assertConflict();
        $this->assertDatabaseCount('products', 0);
        $this->postJson($url, $confirm)->assertCreated()->assertJsonPath('created', 2);
        $this->postJson($url, $body)->assertOk()->assertJsonPath('token', null);
    }

    public function test_table_failure_after_second_insert_rolls_back_entire_batch(): void
    {
        $url = $this->root.'table-import';
        $file = UploadedFile::fake()->createWithContent('rows.csv', "name\nFixture1\nFixture2");
        $body = ['kind' => 'asset', 'category_id' => 91, 'map' => ['name' => 0], 'file' => $file];
        $token = $this->postJson($url, ['action' => 'preview'] + $body)->assertOk()->json('token');
        $writes = 0;
        DB::listen(function ($event) use (&$writes) {
            if (preg_match('/^insert into .products. /i', $event->sql) && ++$writes === 2) {
                throw ValidationException::withMessages(['file' => 'Fixture rollback']);
            }
        });
        $this->postJson($url, ['action' => 'confirm', 'approved' => true, 'token' => $token] + $body)->assertUnprocessable();
        $this->assertSame(2, $writes);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_events', 0);
    }

    public function test_table_permission_and_new_duplicates_are_rechecked_on_confirmation(): void
    {
        $url = $this->root.'table-import';
        $body = ['kind' => 'asset', 'category_id' => 91, 'map' => ['name' => 0], 'file' => UploadedFile::fake()->createWithContent('items.csv', "name\nSentetik kablo")];
        $token = $this->postJson($url, ['action' => 'preview'] + $body)->assertOk()->json('token');
        $confirm = ['action' => 'confirm', 'approved' => true, 'token' => $token] + $body;
        $this->actingAs($this->viewer)->postJson($url, $confirm)->assertForbidden();
        $this->actingAs($this->admin);
        $this->createProduct();
        $this->postJson($url, $confirm)->assertConflict();
        $this->assertDatabaseCount('products', 1);
    }

    public function test_excel_shared_strings_sparse_cells_and_formula_rejection(): void
    {
        $url = $this->root.'table-import';
        $disk = Storage::fake('table');
        $disk->put('example.xlsx', ReportFile::download('xlsx', [['name' => 'Fixture']])->getContent());
        $path = $disk->path('example.xlsx');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $zip->addFromString('xl/sharedStrings.xml', '<sst><si><t>name</t></si><si><t>brand</t></si><si><t>barcode</t></si><si><r><t>Örnek </t></r><r><t>ürün</t></r></si><si><t>0003</t></si></sst>');
        $xml = '<worksheet><sheetData><row><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row><row><c r="A2" t="s"><v>3</v></c><c r="C2" t="s"><v>4</v></c></row></sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
        $upload = fn () => UploadedFile::fake()->createWithContent('test.xlsx', $disk->get('example.xlsx'));
        $this->postJson($url, ['action' => 'inspect', 'file' => $upload()])->assertOk()->assertJsonPath('sample', ['Örnek ürün', '', '0003']);
        $this->assertTrue($zip->open($path));
        $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('<v>4</v>', '<f>1+1</f><v>2</v>', $xml));
        $zip->close();
        $this->postJson($url, ['action' => 'inspect', 'file' => $upload()])->assertUnprocessable();
    }

    public function test_invalid_table_structures_are_rejected(): void
    {
        foreach (['bad.json' => '[{"nested":[]}]', 'bad.csv' => "A;A\n1;2", 'bad.xlsx' => 'invalid', 'bad.xls' => 'invalid'] as $name => $raw) {
            $this->postJson($this->root.'table-import', ['action' => 'inspect', 'file' => UploadedFile::fake()->createWithContent($name, $raw)])->assertUnprocessable();
        }
        $this->assertDatabaseCount('products', 0);
    }

    public function test_sequence_retries_versions_and_archive(): void
    {
        $payload = $this->base + $this->key();
        $id = $this->postJson($this->url, $payload)->assertOk()->json('id');
        $this->postJson($this->url, $payload)->assertJsonPath('id', $id);
        $this->postJson($this->url, ['name' => 'X'] + $payload)->assertConflict();
        $url = $this->url.'/'.$id;
        $first = $this->getJson($url)->assertOk()->assertJsonPath('code', 'U00001')->json('uuid');
        $this->patchJson($url, ['action' => 'archive', 'version' => 1] + $this->key())->assertOk();
        $this->patchJson($url, ['action' => 'restore', 'version' => 1] + $this->key())->assertConflict();
        $this->patchJson($url, ['action' => 'restore', 'version' => 2] + $this->key())->assertOk();
        $this->getJson($url)->assertJsonPath('uuid', $first)->assertJsonPath('status', 'draft')->assertJsonCount(3, 'history');
        $this->getJson($this->createProduct())->assertJsonPath('code', 'U00002');
        foreach (['categories', 'locations'] as $type) {
            $this->patchJson($this->root.$type.'/91', ['action' => 'remove'] + $this->key())->assertUnprocessable();
        }
    }

    public function test_scope_redaction_and_roles(): void
    {
        $url = $this->createProduct();
        $this->postJson($this->url, ['category_id' => 92] + $this->base + $this->key())->assertNotFound();
        $this->postJson($this->url, ['location_ids' => [92]] + $this->base + $this->key())->assertUnprocessable();
        $this->getJson('/api/workspaces/92/inventories/92/products/'.basename($url))->assertNotFound();
        $this->actingAs($this->viewer)->getJson($url)->assertNotFound();
        $this->postJson($this->url, $this->base + $this->key())->assertForbidden();
        $scope = ['workspace_id' => 91, 'inventory_id' => 91, 'user_id' => $this->viewer->id];
        DB::table('categories_access')->insert($scope + ['node_id' => 91]);
        $this->getJson($url)->assertNotFound();
        DB::table('locations_access')->insert($scope + ['node_id' => 91]);
        $this->getJson($url)->assertOk()->assertJsonMissingPath('purchases')->assertJsonMissingPath('notes')->assertJsonMissingPath('history');
        $this->patchJson($url, ['action' => 'archive', 'version' => 1] + $this->key())->assertForbidden();
        DB::table('inventory_members')->where($scope)->update(['role' => 'operator', 'abilities' => '["product.edit"]']);
        $this->patchJson($url, ['action' => 'purchase', 'version' => 1] + $this->key())->assertForbidden();
        $this->patchJson($url, ['action' => 'save', 'name' => 'Operatör', 'version' => 1, 'notes' => null] + $this->base + $this->key())->assertOk();
        $this->actingAs($this->admin)->getJson($url)->assertJsonPath('notes', 'Özel not')->assertJsonPath('name', 'Operatör');
    }

    public function test_technical_types_and_custom_values(): void
    {
        $field = ['key' => 'mode', 'label' => 'Tür', 'type' => 'select', 'options' => ['A', 'B']];
        foreach ([['length' => 'bad'], ['mode' => 'C'], ['other' => 'foo']] as $values) {
            $this->postJson($this->url, ['custom' => [$field], 'values' => $values] + $this->base + $this->key())->assertUnprocessable();
        }
        $url = $this->createProduct(['custom' => [$field], 'values' => ['length' => '2.25', 'mode' => 'B']]);
        $this->getJson($url)->assertJsonPath('attributes.1.value', 'B')->assertJsonPath('attributes.0.unit', 'm');
    }

    public function test_serial_device_and_location(): void
    {
        $url = $this->createProduct(['kind' => 'asset', 'tracking' => 'individual', 'unit' => 'adet', 'location_ids' => []]);
        $device = ['action' => 'device', 'serial' => 'TEST-001', 'working' => 'working', 'physical' => 'used', 'location_id' => 91, 'version' => 1];
        $this->patchJson($url, ['location_id' => 92] + $device + $this->key())->assertNotFound();
        $this->patchJson($url, $device + $this->key())->assertOk();
        $this->patchJson($url, ['version' => 2] + $device + $this->key())->assertUnprocessable();
        $this->getJson($url)->assertJsonPath('devices.0.code', 'U00001-001')->assertJsonCount(1, 'devices');
        $instance = $this->getJson($url)->json('devices.0');
        $update = ['action' => 'condition', 'device_id' => $instance['id'], 'version' => 2, 'working' => 'faulty', 'physical' => 'damaged'];
        $other = $this->createProduct(['tracking' => 'individual', 'unit' => 'adet', 'location_ids' => []]);
        $this->patchJson($other, ['version' => 1] + $update + $this->key())->assertNotFound();
        $this->patchJson($url, $update + $this->key())->assertOk();
        $this->getJson($url)->assertJsonPath('devices.0.working', 'faulty')->assertJsonPath('devices.0.uuid', $instance['uuid'])->assertJsonPath('devices.0.location_id', 91);
        $this->patchJson($this->root.'locations/91', ['action' => 'archive'] + $this->key())->assertUnprocessable();
    }

    public function test_purchase_precision_and_history(): void
    {
        $url = $this->createProduct();
        $purchase = ['action' => 'purchase', 'version' => 1, 'purchased_on' => '2026-01-02', 'quantity' => '0.1234', 'unit_price' => '0.1234', 'supplier' => 'Örnek', 'currency' => 'TRY', 'invoice' => 'TEST-01', 'warranty_until' => '2027-01-02'];
        foreach ([['quantity' => '0'], ['quantity' => '1.12345'], ['unit_price' => '1.23456'], ['unit_price' => '-1']] as $invalid) {
            $this->patchJson($url, $invalid + $purchase + $this->key())->assertUnprocessable();
        }
        $req = $purchase + $this->key();
        $this->patchJson($url, $req)->assertOk();
        $this->patchJson($url, $req)->assertOk();
        $this->getJson($url)->assertJsonPath('purchases.0.total', '0.01522756');
        $this->patchJson($url, ['version' => 2, 'unit_price' => '0.0001'] + $purchase + $this->key())->assertOk();
        $this->getJson($url)->assertJsonCount(2, 'purchases')->assertJsonPath('purchases.0.total', '0.00001234');
    }
}
