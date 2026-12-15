<?php

namespace Tests\Feature;

use App\Models\ExchangePackage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use DatabaseTransactions;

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
        Storage::fake('local');
        $this->actingAs($this->admin);
        $this->id = $this->product('quantity', 'adet');
    }

    private function product(string $tracking, string $unit): int
    {
        return $this->postJson('/api/workspaces/81/inventories/81/products', ['name' => 'Test', 'category_id' => 81, 'kind' => 'consumable', 'tracking' => $tracking, 'unit' => $unit, 'status' => 'active', 'tags' => [], 'values' => [], 'custom' => [], 'location_ids' => [], 'request_id' => Str::uuid()->toString()])->assertOk()->json('id');
    }

    public function test_package_scanner_failure_blocks_review(): void
    {
        config(['services.clamscan' => '/fixture/clamscan']);
        \Illuminate\Support\Facades\Process::fake(function () {
            throw new \RuntimeException('private-fixture');
        });
        $this->sendPackage('fixture')->assertStatus(503)->assertDontSee('private-fixture');
        $this->assertDatabaseCount('import_reviews', 0);
    }

    private function sendPackage(string $bytes)
    {
        return $this->postJson('/api/workspaces/81/inventories/81/imports', ['package' => UploadedFile::fake()->createWithContent('fixture.bkstok', $bytes)]);
    }

    public function test_review_requires_consent_and_never_activates(): void
    {
        $url = '/api/workspaces/81/inventories/81/imports';
        $bytes = ExchangePackage::make(['name' => 'Fixture', 'attributes' => [['name' => 'power', 'value' => 10, 'verification' => 'unknown', 'source_ids' => ['s']]]], [['id' => 's', 'type' => 'label', 'description' => 'Test']]);
        $id = $this->sendPackage($bytes)->assertCreated()->json('id');
        $this->sendPackage($bytes)->assertOk()->assertJsonPath('id', $id);
        $this->assertDatabaseCount('products', 1);
        $this->getJson($url)->assertJsonPath('0.state', 'pending');
        $fields = ['import_id' => $id, 'name' => 'Fixture', 'category_id' => 81, 'kind' => 'asset', 'tracking' => 'quantity', 'unit' => 'adet', 'tags' => [], 'location_ids' => [], 'values' => [], 'custom' => [], 'request_id' => (string) Str::uuid()];
        $target = '/api/workspaces/81/inventories/81/products';
        $this->postJson($target, $fields + ['status' => 'draft', 'selected' => []])->assertUnprocessable();
        $this->postJson($target, $fields + ['status' => 'active', 'approved' => true, 'selected' => []])->assertUnprocessable();
        $this->postJson($target, $fields + ['status' => 'draft', 'approved' => true, 'selected' => [0]])->assertUnprocessable();
        $req = $fields + ['status' => 'draft', 'approved' => true, 'selected' => []];
        $product = $this->postJson($target, $req)->assertOk()->json('id');
        $this->postJson($target, $req)->assertJsonPath('id', $product);
        $this->postJson($target, ['request_id' => (string) Str::uuid()] + $req)->assertConflict();
        $this->assertDatabaseHas('products', $this->scope + ['id' => $product, 'status' => 'draft']);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->getJson($url)->assertJsonPath('0.state', 'approved');
        $export = $this->get($url.'?export='.$product)->assertOk()->getContent();
        $this->sendPackage($export)->assertCreated();
        $this->actingAs($this->viewer);
        $this->getJson($url)->assertForbidden();
        $this->getJson($url.'?export='.$product)->assertForbidden();
        $this->sendPackage($bytes)->assertForbidden();
        $this->getJson(str_replace('inventories/81', 'inventories/82', $url))->assertNotFound();
    }

    public function test_selected_label_and_cancelled_import(): void
    {
        $pkg = ExchangePackage::make(['name' => 'Test', 'attributes' => [['name' => 'voltage', 'value' => '12.5000', 'unit' => 'V', 'verification' => 'label', 'source_ids' => ['s']]]], [['id' => 's', 'type' => 'label', 'description' => 'Fixture']]);
        $id = $this->sendPackage($pkg)->assertCreated()->json('id');
        $this->postJson('/api/workspaces/81/inventories/81/imports', ['cancel' => $id])->assertNoContent();
        $fields = ['import_id' => $id, 'approved' => true, 'selected' => [0], 'name' => 'Test', 'category_id' => 81, 'kind' => 'asset', 'tracking' => 'quantity', 'unit' => 'adet', 'tags' => [], 'status' => 'draft', 'request_id' => (string) Str::uuid()];
        $url = '/api/workspaces/81/inventories/81/products';
        $this->postJson($url, $fields)->assertConflict();
        $this->sendPackage($pkg)->assertOk()->assertJsonPath('id', $id);
        $created = $this->postJson($url, $fields)->assertOk()->json('id');
        $export = $this->get('/api/workspaces/81/inventories/81/imports?export='.$created.'&sources=1')->assertOk()->getContent();
        $tmp = UploadedFile::fake()->createWithContent('export.bkstok', $export);
        $parsed = ExchangePackage::read($tmp->getRealPath());
        $this->assertSame('voltage', $parsed['product']['attributes'][0]['name']);
        $this->assertSame('Fixture', $parsed['sources'][0]['description']);
        $this->getJson($url.'/'.$created)->assertJsonPath('attributes.0.value', '12.5000')->assertJsonPath('attributes.0.unit', 'V');
        $this->getJson($url.'/'.$this->id)->assertJsonCount(0, 'attributes')->assertJsonPath('status', 'active');
    }

    public function test_approved_package_attachment_transfer_and_export(): void
    {
        $base = '/api/workspaces/81/inventories/81/';
        $image = UploadedFile::fake()->image('fixture.png', 32, 24)->get();
        $pdf = "%PDF-1.4\nTest\n%%EOF";
        $bytes = ExchangePackage::make(['name' => 'Meter', 'attributes' => []], [], ['images/test.png' => $image, 'documents/manual.pdf' => $pdf]);
        $review = $this->sendPackage($bytes)->assertCreated()->json('id');
        $this->assertDatabaseCount('media_files', 0);
        $fields = ['import_id' => $review, 'approved' => true, 'selected' => [], 'name' => 'Meter', 'category_id' => 81, 'kind' => 'asset', 'tracking' => 'quantity', 'unit' => 'adet', 'tags' => [], 'status' => 'draft', 'request_id' => (string) Str::uuid()];
        $id = $this->postJson($base.'products', $fields)->assertOk()->json('id');
        $url = $base.'media/product/'.$id;
        $upload = fn ($body) => UploadedFile::fake()->createWithContent('example.bkstok', $body);
        $post = ['review' => $review, 'file' => $upload($bytes), 'attachment' => 'images/test.png', 'confirmed' => true, 'kind' => 'ai'];
        $this->postJson($url, ['confirmed' => false] + $post)->assertUnprocessable();
        $wrong = ExchangePackage::make(['name' => 'Other', 'attributes' => []], [], ['images/test.png' => $image]);
        $this->postJson($url, ['file' => $upload($wrong)] + $post)->assertConflict();
        $this->postJson($url, ['attachment' => 'images/absent.png'] + $post)->assertUnprocessable();
        $this->postJson($url, ['kind' => 'photo'] + $post)->assertUnprocessable();
        $this->actingAs($this->viewer)->postJson($url, $post)->assertForbidden();
        $this->actingAs($this->admin);
        $media = $this->postJson($url, $post)->assertCreated()->json('id');
        $this->postJson($url, $post)->assertConflict();
        $manual = $this->postJson($url, ['kind' => 'manual', 'attachment' => 'documents/manual.pdf'] + $post)->assertCreated()->json('id');
        $export = $base.'imports?export='.$id;
        $plain = $upload($this->get($export)->assertOk()->getContent());
        $this->assertSame([], ExchangePackage::read($plain->getRealPath())['attachments']);
        $package = $upload($this->get($export.'&media='.$media)->assertOk()->getContent());
        $result = ExchangePackage::read($package->getRealPath(), 'images/ai.webp');
        $this->assertSame(1024, getimagesizefromstring($result['content'])[0]);
        $document = $upload($this->get($export.'&media='.$manual)->assertOk()->getContent());
        $this->assertSame($pdf, ExchangePackage::read($document->getRealPath(), 'documents/manual.pdf')['content']);
        $this->getJson($base.'imports?export='.$this->id.'&media='.$media)->assertNotFound();
        $another = $this->sendPackage($wrong)->assertCreated()->json('id');
        $reviews = collect($this->getJson($base.'imports')->assertOk()->json());
        $this->assertSame([$id], $reviews->firstWhere('id', $another)['image_matches']);
        $this->assertDatabaseCount('media_files', 2);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('products', ['id' => $id, 'status' => 'draft']);
    }

    public function test_broken_package_rejected(): void
    {
        $this->sendPackage('broken')->assertUnprocessable();
        $bytes = ExchangePackage::make(['name' => 'Fixture', 'attributes' => []], []);
        foreach (['../test', 'extra.exe', 'product.json', 'manifest.json'] as $name) {
            $path = tempnam(sys_get_temp_dir(), 'bkt');
            try {
                file_put_contents($path, $bytes);
                $zip = new \ZipArchive;
                $this->assertTrue($zip->open($path));
                $zip->addFromString($name, '{}');
                $zip->close();
                $this->sendPackage(file_get_contents($path))->assertUnprocessable();
            } finally {
                unlink($path);
            }
        }
        $this->assertDatabaseCount('import_reviews', 0);
    }
}
