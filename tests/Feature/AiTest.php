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


    public function test_free_only(): void
    {
        foreach (['openai','ollama'] as $provider) {
            $this->postJson($this->url, compact('provider') + ['action'=>'run','consent'=>true])->assertUnprocessable();
        }
        $input = ['action'=>'lookup','isbn'=>'9780306406157','consent'=>true];
        $this->postJson($this->url, ['isbn'=>'9780306406158']+$input)->assertUnprocessable();
        $this->postJson($this->url, ['consent'=>false]+$input)->assertUnprocessable();
        $this->getJson(str_replace('/81/ai','/82/ai',$this->url))->assertNotFound();
        $this->actingAs($this->viewer)->postJson($this->url,$input)->assertForbidden();
        Http::assertNothingSent();
        Http::fake(['openlibrary.org/*'=>Http::response(['ISBN:9780306406157'=>['title'=>'Book','authors'=>[['name'=>'Writer']]]])]);
        $this->actingAs($this->admin)->postJson($this->url,$input)->assertOk()->assertJsonPath('author','Writer');
        Http::assertSentCount(1);
    }
}
