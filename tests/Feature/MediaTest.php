<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MediaTest extends TestCase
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
        Storage::fake('local');
        $this->actingAs($this->admin);
        $this->id = $this->product('quantity', 'adet');
    }

    private function product(string $tracking, string $unit): int
    {
        return $this->postJson('/api/workspaces/81/inventories/81/products', ['name' => 'Test', 'category_id' => 81, 'kind' => 'consumable', 'tracking' => $tracking, 'unit' => $unit, 'status' => 'active', 'tags' => [], 'values' => [], 'custom' => [], 'location_ids' => [], 'request_id' => Str::uuid()->toString()])->assertOk()->json('id');
    }

    public function test_private_gallery(): void
    {
        $url = '/api/workspaces/81/inventories/81/media/product/'.$this->id;
        $photo = UploadedFile::fake()->image('photo.png', 100, 60);
        $data = ['kind' => 'photo', 'file' => $photo];
        $id = $this->postJson($url, $data)->assertCreated()->json('id');
        $this->postJson($url, $data)->assertConflict();
        $this->postJson($url, $data + ['rotation' => '90', 'previous' => $id])->assertCreated();
        $this->postJson($url, ['featured' => $id])->assertNoContent();
        $this->getJson($url)->assertJsonCount(2, 'files');
        $this->assertSame($photo->get(), $this->get("$url/$id/original")->assertOk()->getContent());
        $this->assertDatabaseHas('inventory_audit', $this->scope + ['action' => 'media_original', 'success' => true]);
        $this->get("/api/workspaces/81/inventories/81/media/location/81/$id/256")->assertNotFound();
        $this->actingAs($this->viewer);
        $this->getJson($url)->assertNotFound();
        $this->getJson($this->url)->assertOk()->assertJsonCount(0, 'products');
        $catalog = '/api/workspaces/81/inventories/81/products';
        $this->getJson($catalog)->assertOk()->assertJsonCount(0, 'items');
        DB::table('categories_access')->insert($this->scope + ['node_id' => 81, 'user_id' => $this->viewer->id]);
        $this->getJson($this->url)->assertOk()->assertJsonPath('products.0.cover.id', $id)->assertJsonPath('products.0.cover.ai', false);
        $this->getJson($catalog)->assertOk()->assertJsonPath('items.0.cover.id', $id);
        $this->postJson($url, $data)->assertForbidden();
        $this->get("$url/$id/original")->assertForbidden();
        foreach ([256, 512, 1024] as $n) {
            $size = getimagesizefromstring($this->get("$url/$id/$n")->assertOk()->getContent());
            $this->assertSame([$n, $n, 'image/webp'], [$size[0], $size[1], $size['mime']]);
        }
        $this->getJson(str_replace('inventories/81', 'inventories/82', $url))->assertNotFound();
    }

    public function test_purchase_documents_are_private_and_bound_to_one_product(): void
    {
        $base = '/api/workspaces/81/inventories/81';
        $product = "$base/products/$this->id";
        $url = "$base/media/product/$this->id";
        $this->patchJson($product, ['action' => 'purchase', 'version' => 1, 'purchased_on' => '2026-01-02', 'quantity' => '1', 'unit_price' => '1', 'supplier' => 'Test', 'currency' => 'TRY', 'request_id' => Str::uuid()->toString()])->assertOk();
        $purchase = $this->getJson($product)->json('purchases.0.id');
        $file = fn (string $text) => UploadedFile::fake()->createWithContent('test.pdf', "%PDF-1.4\n%$text\n%%EOF");
        $data = ['purchase_id' => $purchase, 'kind' => 'invoice', 'file' => $file('test')];
        $other = $this->product('quantity', 'adet');
        $this->postJson("$base/media/product/$other", $data)->assertNotFound();
        $this->postJson("$base/media/location/81", $data)->assertUnprocessable();
        $this->postJson($url, ['kind' => 'other'] + $data)->assertUnprocessable();
        $id = $this->postJson($url, $data)->assertCreated()->json('id');
        $this->postJson($url, ['previous' => $id, 'kind' => 'invoice', 'file' => $file('v2')])->assertCreated();
        $this->postJson($url, ['kind' => 'warranty', 'file' => $file('warranty')] + $data)->assertCreated();
        $rows = $this->getJson($url)->assertJsonCount(3, 'files')->json('files');
        $this->assertSame([$purchase], array_values(array_unique(array_column($rows, 'purchase_id'))));
        DB::table('categories_access')->insert($this->scope + ['node_id' => 81, 'user_id' => $this->viewer->id]);
        $this->actingAs($this->viewer)->getJson($url)->assertOk()->assertJsonCount(0, 'files');
        $this->get("$url/$id/pdf")->assertNotFound();
        $this->postJson($url, $data)->assertForbidden();
    }

    public function test_technical_files_and_encrypted_scoped_archive(): void
    {
        $base = '/api/workspaces/81/inventories/81/';
        $url = $base.'media/product/'.$this->id;
        $vault = $base.'vault';
        $text = "Fixture v16\nTest document";
        $file = fn () => UploadedFile::fake()->createWithContent('fixture.txt', $text);
        $id = $this->postJson($url, ['kind' => 'text', 'file' => $file()])->assertCreated()->json('id');
        $this->get("$url/$id/256")->assertForbidden();
        $this->get("$url/$id/original")->assertOk()->assertContent($text);
        $this->postJson($url, ['kind' => 'text', 'file' => $file()])->assertConflict();
        $this->postJson($base.'media/location/81', ['kind' => 'text', 'file' => $file()])->assertCreated();
        DB::table('inventories')->insert(['id' => 82, 'workspace_id' => 81, 'name' => 'Other']);
        $outside = (array) DB::table('media_files')->where($this->scope)->where('id', $id)->first();
        DB::table('media_files')->insert(['id' => (string) Str::uuid(), 'series' => (string) Str::uuid(), 'inventory_id' => 82] + $outside);
        $this->getJson($url)->assertJsonPath('files.0.copies', 2);
        $this->postJson($url, ['kind' => 'cad', 'file' => UploadedFile::fake()->createWithContent('bad.stp', 'not CAD')])->assertUnprocessable();
        $cad = "ISO-10303-21;\nHEADER;\nENDSEC;\nDATA;\nENDSEC;\nEND-ISO-10303-21;";
        $this->postJson($url, ['kind' => 'cad', 'file' => UploadedFile::fake()->createWithContent('fixture.step', $cad)])->assertCreated();
        $pass = Str::random(32);
        $auth = ['action' => 'media', 'current_password' => 'password', 'backup_password' => $pass, 'confirmation' => $pass, 'confirmed' => true];
        $this->postJson($vault, ['confirmed' => false] + $auth)->assertUnprocessable();
        $this->postJson($vault, ['current_password' => 'invalid'] + $auth)->assertForbidden();
        $bytes = $this->postJson($vault, $auth)->assertOk()->assertHeader('Content-Type', 'application/zip')->getContent();
        $this->assertStringNotContainsString('fixture.txt', $bytes);
        $disk = Storage::disk('local');
        $disk->put('check.zip', $bytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($disk->path('check.zip')));
        $this->assertSame(4, $zip->numFiles);
        $this->assertFalse($zip->getFromName('manifest.json'));
        $zip->setPassword($pass);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $this->assertCount(3, $manifest['files']);
        foreach ($manifest['files'] as $entry) {
            $this->assertSame(\ZipArchive::EM_AES_256, $zip->statName($entry['path'])['encryption_method']);
            $this->assertSame($entry['sha256'], hash('sha256', $zip->getFromName($entry['path'])));
        }
        $zip->close();
        $this->assertDatabaseHas('inventory_audit', $this->scope + ['action' => 'vault_media', 'success' => true]);
        $ref = $this->postJson($vault, ['action' => 'create'] + $auth)->assertOk()->assertJsonPath('files', 3)->json('reference');
        $this->postJson($vault, ['action' => 'verify', 'reference' => $ref] + $auth)->assertOk()->assertJsonPath('files', 3);
        $disk->put("media/81/81/product/$this->id/$id/original", str_repeat('x', strlen($text)));
        $this->postJson($vault, $auth)->assertConflict();
        DB::table('categories_access')->insert($this->scope + ['node_id' => 81, 'user_id' => $this->viewer->id]);
        $this->actingAs($this->viewer)->getJson($url)->assertJsonCount(0, 'files');
        $this->get("$url/$id/original")->assertNotFound();
        $this->postJson($vault, $auth)->assertForbidden();
    }

    public function test_staging_rejects_upload_without_scanner(): void
    {
        config(['services.clamscan' => null]);
        $this->app['env'] = 'staging';
        try {
            \App\Models\UploadScan::check('fixture');
            $this->fail('Missing scanner accepted');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(503, $error->getStatusCode());
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_upload_requires_a_clean_scan_before_persistence(): void
    {
        config(['services.clamscan' => '/fixture/clamscan']);
        $pdf = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF";
        $url = '/api/workspaces/81/inventories/81/media/location/81';
        $send = fn () => $this->postJson($url, ['kind' => 'invoice', 'file' => UploadedFile::fake()->createWithContent('a.pdf', $pdf)]);
        $responses = [[1, 'private-fixture'], [2, 'error'], [0, ''], [0, "stdin: OK\n"]];
        Process::fake(function ($process) use (&$responses, $pdf) {
            $this->assertSame($pdf, $process->input);
            [$code, $message] = array_shift($responses);

            return Process::result($message, '', $code);
        });
        $send()->assertUnprocessable()->assertDontSee('private-fixture');
        $send()->assertStatus(503);
        $send()->assertStatus(503);
        $this->assertDatabaseCount('media_files', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('media'));
        $send()->assertCreated();
        $this->assertDatabaseCount('media_files', 1);
    }

    public function test_documents(): void
    {
        $url = '/api/workspaces/81/inventories/81/media/location/81';
        $this->postJson($url, ['kind' => 'photo', 'file' => UploadedFile::fake()->createWithContent('bad.png', 'invalid')])->assertUnprocessable();
        $this->postJson($url, ['kind' => 'invoice', 'file' => UploadedFile::fake()->createWithContent('bad.pdf', "%PDF-1.4\n/JavaScript\n%%EOF")])->assertUnprocessable();
        $id = $this->postJson($url, ['kind' => 'invoice', 'file' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")])->assertCreated()->json('id');
        $this->get("$url/$id/pdf")->assertOk();
        DB::table('locations_access')->insert($this->scope + ['node_id' => 81, 'user_id' => $this->viewer->id]);
        $this->actingAs($this->viewer)->get("$url/$id/pdf")->assertNotFound();
    }
}
