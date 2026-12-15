<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiTest extends TestCase
{
    use DatabaseTransactions;

    private array $scope = ['workspace_id' => 81, 'inventory_id' => 81];

    private User $admin;

    private User $viewer;

    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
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

    private string $url = '/api/workspaces/81/inventories/81/ai';

    private function profile(string $provider, string $task, array $extra = []): array
    {
        $password = Str::random(30);
        $this->admin->forceFill(['password' => $password])->save();
        $this->postJson($this->url, $extra + ['action' => 'configure', 'task' => $task, 'provider' => $provider, 'model' => 'fixture', 'daily' => 3, 'monthly' => 5, 'budget' => 0, 'estimate' => 0, 'enabled' => true, 'current_password' => $password])->assertNoContent();

        return ['action' => 'run', 'task' => $task, 'request_id' => (string) Str::uuid(), 'consent' => true, 'revision' => $this->getJson($this->url)->assertOk()->json('settings.0.revision')];
    }

    public function test_catalog_preview_is_bounded_private_and_replayable(): void
    {
        config(['ai.ollama' => true]);
        Http::fake(['127.0.0.1:11434/*' => Http::sequence()
            ->push(['done' => true, 'response' => '{"brightness":31,"contrast":0}'])
            ->push(['done' => true, 'response' => '{"brightness":10,"contrast":5,"crop":true}'])]);
        $req = $this->profile('ollama', 'catalog');
        $this->postJson($this->url, $req)->assertUnprocessable();
        $req['photo'] = UploadedFile::fake()->image('fixture.png', 80, 40);
        $this->actingAs($this->viewer)->postJson($this->url, $req)->assertForbidden();
        $this->actingAs($this->admin)->postJson($this->url, $req)->assertStatus(502);
        $req['request_id'] = (string) Str::uuid();
        $res = $this->postJson($this->url, $req)->assertOk()->assertJsonPath('settings', ['brightness' => 10, 'contrast' => 5]);
        $image = $res->json('image');
        $size = getimagesizefromstring(base64_decode($image));
        $this->assertSame([1024, 1024, 'image/webp'], [$size[0], $size[1], $size['mime']]);
        $this->postJson($this->url, $req)->assertJsonPath('image', $image);
        $this->assertDatabaseCount('import_reviews', 0);
        $this->assertDatabaseCount('products', 1);
        Http::assertSentCount(2);
    }

    public function test_ocr_requires_label_text(): void
    {
        config(['ai.ollama' => true]);
        Http::fake(['127.0.0.1:11434/*' => Http::response(['done' => true, 'response' => '{"name":"Meter","ocr_text":" "}'])]);
        $this->postJson($this->url, $this->profile('ollama', 'ocr') + ['photo' => UploadedFile::fake()->image('fixture.png')])->assertStatus(502);
        $this->assertDatabaseCount('import_reviews', 0);
    }

    public function test_local_image_and_replay(): void
    {
        config(['ai.ollama' => true]);
        Http::fake(['127.0.0.1:11434/*' => Http::response(['done' => true, 'response' => json_encode(['name' => 'Meter', 'attributes' => [['name' => 'power', 'value' => 5, 'verification' => 'manufacturer']], 'ocr_text' => 'TEST']), 'eval_count' => 25])]);
        $req = $this->profile('ollama', 'ocr') + ['photo' => UploadedFile::fake()->image('private.png', 50, 50)];
        $this->postJson($this->url, ['consent' => false] + $req)->assertUnprocessable();
        Http::assertNothingSent();
        $id = $this->postJson($this->url, $req)->assertOk()->assertJsonPath('state', 'completed')->json('review_id');
        $this->postJson($this->url, $req)->assertJsonPath('review_id', $id);
        $this->postJson($this->url, ['text' => 'changed'] + $req)->assertConflict();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_starts_with($r->data()['images'][0], 'UklGR') && ! str_contains($r->body(), 'private.png'));
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->getJson('/api/workspaces/81/inventories/81/imports')->assertJsonPath('0.state', 'pending')->assertJsonPath('0.payload.product.attributes.0.verification', 'ai_estimate');
        $this->actingAs($this->viewer)->postJson($this->url, $req)->assertForbidden();
        $this->getJson($this->url)->assertForbidden();
        $this->getJson(str_replace('/81/ai', '/82/ai', $this->url))->assertNotFound();
    }

    public function test_cloud_gates_and_budget(): void
    {
        config(['ai.openai' => false]);
        Http::fake(['api.openai.com/*' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"name":"Sample","attributes":[]}']]]], 'usage' => ['input_tokens' => 10, 'output_tokens' => 25]])]);
        $key = Str::random(32);
        $req = $this->profile('openai', 'specs', ['api_key' => $key, 'estimate' => 10, 'budget' => 10]) + ['text' => 'Synthetic sample'];
        $this->assertStringNotContainsString($key, DB::table('ai_profiles')->where($this->scope)->value('credential'));
        $this->postJson($this->url, $req)->assertConflict();
        config(['ai.openai' => true]);
        $this->postJson($this->url, $req)->assertForbidden();
        Http::assertNothingSent();
        $req['paid_consent'] = true;
        $this->postJson($this->url, $req)->assertOk();
        $this->postJson($this->url, ['request_id' => (string) Str::uuid()] + $req)->assertStatus(429);
        $history = $this->getJson($this->url)->assertJsonPath('settings.0.spent', 10)->assertJsonPath('history.0.input_tokens', 10);
        $this->assertStringNotContainsString($key, $history->getContent());
        $this->assertStringNotContainsString('Synthetic sample', $history->getContent());
        Http::assertSentCount(1);
    }

    public function test_provider_failure_is_sanitized_and_limited(): void
    {
        config(['ai.ollama' => true]);
        Http::fake(['127.0.0.1:11434/*' => Http::response(['done' => true, 'response' => 'not JSON secret'])]);
        $req = $this->profile('ollama', 'describe', ['daily' => 1]) + ['text' => 'Example'];
        $this->postJson($this->url, $req)->assertStatus(502)->assertExactJson(['state' => 'failed']);
        $this->postJson($this->url, $req)->assertJsonPath('state', 'failed');
        $this->postJson($this->url, ['request_id' => (string) Str::uuid()] + $req)->assertStatus(429);
        $this->assertDatabaseCount('import_reviews', 0);
        Http::assertSentCount(1);
    }

    public function test_research_requires_provider_sources(): void
    {
        config(['ai.openai' => true]);
        $reply = fn ($url, $attributes = []) => ['status' => 'completed', 'output' => [['type' => 'web_search_call', 'status' => 'completed', 'action' => ['sources' => [['url' => 'https://example.org/manual']]]], ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['name' => 'Fixture', 'attributes' => $attributes, 'sources' => [['id' => 's1', 'url' => $url]]])]]]]];
        Http::fake(['api.openai.com/*' => Http::sequence()->push($reply('https://example.org/other'))->push($reply('https://example.org/manual', [['name' => 'Power', 'value' => 5]]))->push($reply('https://example.org/manual', [['name' => 'Power', 'value' => 5, 'source_ids' => ['s1']]]))]);
        $req = $this->profile('openai', 'research', ['api_key' => Str::random(32), 'estimate' => 5, 'budget' => 20]) + ['text' => 'Fixture', 'paid_consent' => true];
        $this->postJson($this->url, $req)->assertStatus(502);
        $this->postJson($this->url, ['request_id' => (string) Str::uuid()] + $req)->assertStatus(502);
        $this->assertDatabaseCount('import_reviews', 0);
        $this->postJson($this->url, ['request_id' => (string) Str::uuid()] + $req)->assertOk();
        $this->getJson('/api/workspaces/81/inventories/81/imports')->assertJsonPath('0.payload.sources.0.url', 'https://example.org/manual');
        Http::assertSentCount(3);
    }
}
