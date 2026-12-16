<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StructureTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $viewer;

    private string $root = '/api/workspaces/71/inventories/71/';

    private string $loc;

    private string $cat;

    private array $category = ['name' => 'Test', 'parent_id' => null, 'icon' => 'Cpu', 'color' => '#0D70B0', 'fields' => [], 'tags' => []];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bkstok_test', DB::connection()->getDatabaseName());
        $this->loc = $this->root.'locations';
        $this->cat = $this->root.'categories';
        $this->admin = User::factory()->create()->refresh();
        $this->viewer = User::factory()->create()->refresh();
        foreach ([71, 72] as $id) {
            DB::table('workspaces')->insert(['id' => $id, 'name' => "W$id"]);
            DB::table('inventories')->insert(['id' => $id, 'name' => "I$id", 'workspace_id' => $id]);
            foreach ([$this->admin, $this->viewer] as $user) {
                if ($id === 72 && $user === $this->viewer) {
                    continue;
                }
                $row = ['workspace_id' => $id, 'user_id' => $user->id];
                DB::table('workspace_members')->insert($row);
                DB::table('inventory_members')->insert($row + ['inventory_id' => $id, 'role' => $user === $this->admin ? 'admin' : 'viewer']);
            }
        }
        $this->actingAs($this->admin);
    }

    public function test_bulk_locations_scope_retry_and_atomicity(): void
    {
        $row = ['parent' => null, 'name' => 'A', 'kind' => 'Dolap', 'position' => 1, 'physical_code' => 'D7'];
        $payload = ['action' => 'bulk', 'parent_id' => null, 'request_id' => (string) Str::uuid(),
            'items' => [$row, ['parent' => 0, 'physical_code' => 'D7-R1', 'kind' => 'Raf'] + $row]];
        $this->actingAs($this->viewer)->postJson($this->loc, $payload)->assertForbidden();
        $this->actingAs($this->admin);
        $other = $this->add('/api/workspaces/72/inventories/72/locations', $row + ['parent_id' => null]);
        $this->postJson($this->loc, ['parent_id' => $other] + $payload)->assertNotFound();
        $bad = $payload;
        $bad['items'][1]['parent'] = 1;
        $this->postJson($this->loc, $bad)->assertUnprocessable();
        $id = $this->add($this->loc, $payload);
        $this->assertSame($id, $this->add($this->loc, $payload));
        $this->assertDatabaseHas('locations', ['inventory_id' => 71, 'physical_code' => 'D7-R1', 'parent_id' => $id]);
        $payload['items'][0]['physical_code'] = 'D8';
        $this->postJson($this->loc, $payload)->assertConflict();
        $payload['request_id'] = (string) Str::uuid();
        $this->postJson($this->loc, $payload)->assertUnprocessable();
        $this->assertDatabaseMissing('locations', ['inventory_id' => 71, 'physical_code' => 'D8']);
    }

    public function test_excel_round_trip_and_guarded_sync(): void
    {
        $this->actingAs($this->viewer)->postJson($this->loc, ['action' => 'sheet'])->assertForbidden();
        $this->actingAs($this->admin);
        $sheet = ['action' => 'sheet'];
        foreach ([$this->loc, $this->cat] as $url) {
            $file = $this->postJson($url, $sheet + ['format' => 'xlsx', 'template' => true])->assertOk()->getContent();
            $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent('test.xlsx', $file);
            $rows = $this->post($url, ['action' => 'parse', 'file' => $upload], ['Accept' => 'application/json'])->assertOk()->json();
            $revision = $this->postJson($url, $sheet)->json('revision');
            $payload = ['action' => 'sync', 'items' => array_reverse($rows), 'revision' => $revision, 'mirror' => false, 'request_id' => (string) Str::uuid()];
            $this->postJson($url, $payload)->assertOk()->assertJsonPath('changed', 2);
            $this->postJson($url, $payload)->assertOk();
            $payload['request_id'] = (string) Str::uuid();
            $this->postJson($url, $payload)->assertUnprocessable();
            $current = $this->postJson($url, $sheet)->json();
            $this->assertCount(2, $current['rows']);
            $payload['revision'] = $current['revision'];
            $payload['items'] = $current['rows'];
            $payload['items'][0]['Parent'] = $current['rows'][1]['Ref'];
            $this->postJson($url, $payload)->assertUnprocessable();
            $this->assertSame($current['revision'], $this->postJson($url, $sheet)->json('revision'));
            $payload['items'] = [$current['rows'][0]];
            $payload['items'][0]['Name'] = 'Updated';
            $payload['mirror'] = true;
            $this->postJson($url, $payload)->assertOk()->assertJsonPath('changed', 2);
            $this->postJson($url, $sheet)->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.Name', 'Updated');
        }
    }

    private function add(string $url, array $data): int
    {
        return $this->postJson($url, $data + ['request_id' => Str::uuid()->toString()])->assertOk()->json('id');
    }

    private function change(string $url, int $id, string $action, array $data = [])
    {
        return $this->patchJson("$url/$id", $data + ['action' => $action, 'request_id' => Str::uuid()->toString()]);
    }

    public function test_move_subtree_retry_and_reject_cycles(): void
    {
        $box = ['kind' => 'Kutu', 'name' => 'Bağlantı', 'parent_id' => null, 'request_id' => Str::uuid()->toString()];
        $id = $this->add($this->loc, $box);
        $this->assertSame($id, $this->add($this->loc, $box));
        $this->postJson($this->loc, ['name' => 'başka'] + $box)->assertConflict();
        $child = $this->add($this->loc, ['kind' => 'Göz', 'name' => 'Alt', 'parent_id' => $id]);
        $shelf = $this->add($this->loc, ['kind' => 'Raf', 'name' => 'Üst', 'parent_id' => null]);
        unset($box['request_id']);
        $this->change($this->loc, $id, 'save', ['parent_id' => $child] + $box)->assertUnprocessable();
        $this->change($this->loc, $id, 'save', ['parent_id' => $shelf] + $box)->assertOk();
        $this->getJson($this->loc)->assertJsonCount(3, 'nodes')->assertJsonPath('nodes.2.path', 'Üst / K01 · Bağlantı / Alt');
        $this->change($this->loc, $id, 'remove')->assertUnprocessable();
        $this->assertDatabaseCount('structure_events', 4);
    }

    public function test_k100_and_no_reuse(): void
    {
        DB::table('locations')->insert(['workspace_id' => 71, 'inventory_id' => 71, 'box_number' => 99, 'kind' => 'Kutu', 'name' => 'Fixture']);
        $box = ['kind' => 'Kutu', 'name' => 'Deneme', 'parent_id' => null];
        $id = $this->add($this->loc, $box);
        $this->getJson($this->loc)->assertJsonFragment(['code' => 'K100']);
        $this->change($this->loc, $id, 'remove')->assertOk();
        $this->add($this->loc, $box);
        $this->getJson($this->loc)->assertJsonFragment(['code' => 'K101']);
    }

    public function test_template_inheritance_conflicts_and_merge(): void
    {
        $field = ['key' => 'length', 'label' => 'Boy', 'type' => 'quantity', 'unit' => 'mm'];
        $parent = $this->add($this->cat, ['fields' => [$field], 'tags' => ['Test']] + $this->category);
        $child = $this->add($this->cat, ['parent_id' => $parent] + $this->category);
        $this->getJson($this->cat)->assertJsonPath('nodes.1.effective.0.unit', 'mm');
        $this->change($this->cat, $child, 'save', ['parent_id' => $parent, 'fields' => [$field]] + $this->category)->assertUnprocessable();
        $this->change($this->cat, $parent, 'merge', ['target' => $child])->assertUnprocessable();
        $this->change($this->cat, $parent, 'remove')->assertUnprocessable();
        $dest = $this->add($this->cat, ['name' => 'Hedef'] + $this->category);
        $this->change($this->cat, $parent, 'merge', ['target' => $dest])->assertOk();
        $this->getJson($this->cat)->assertJsonPath('nodes.0.tags.0', 'Test')->assertJsonPath('nodes.1.effective.0.key', 'length');
        $this->change($this->cat, $parent, 'restore')->assertConflict();
        $this->change($this->cat, $child, 'archive')->assertOk();
        $this->change($this->cat, $child, 'restore')->assertOk();
    }

    public function test_cross_inventory_and_restricted_read(): void
    {
        foreach (['locations', 'categories'] as $resource) {
            $url = $this->root.$resource;
            $data = $resource === 'locations' ? ['kind' => 'Dolap', 'name' => 'Deneme', 'parent_id' => null] : $this->category;
            $this->actingAs($this->admin);
            $other = $this->add('/api/workspaces/72/inventories/72/'.$resource, $data);
            $node = $this->add($url, $data);
            $child = $this->add($url, ['parent_id' => $node] + $data);
            $this->change($url, $node, 'save', ['parent_id' => $other] + $data)->assertNotFound();
            $this->change($url, $child, 'access', ['users' => [$this->viewer->id]])->assertOk();
            $this->actingAs($this->viewer)->getJson($url)->assertJsonCount(0, 'nodes');
            $this->getJson("$url/$node")->assertForbidden();
            $this->postJson($url, $data)->assertForbidden();
            $this->change($url, $node, 'remove')->assertForbidden();
            $this->actingAs($this->admin);
            $this->change($url, $node, 'access', ['users' => [$this->viewer->id]])->assertOk();
            $this->actingAs($this->viewer)->getJson($url)->assertJsonCount(2, 'nodes');
            $this->getJson('/api/workspaces/72/inventories/72/'.$resource)->assertNotFound();
        }
    }

    public function test_foreign_parent_fails_at_database_level(): void
    {
        $other = $this->add('/api/workspaces/72/inventories/72/locations', ['kind' => 'Oda', 'name' => 'Diğer', 'parent_id' => null]);
        $this->expectException(QueryException::class);
        DB::table('locations')->insert(['workspace_id' => 71, 'inventory_id' => 71, 'kind' => 'Raf', 'name' => 'Test', 'parent_id' => $other]);
    }

    public function test_validation_and_archive_permissions(): void
    {
        $node = $this->add($this->cat, $this->category);
        $this->change($this->cat, $node, 'access', ['users' => [$this->admin->id]])->assertUnprocessable();
        $this->change($this->cat, $node, 'access', ['users' => [$this->viewer->id]])->assertOk();
        $this->getJson($this->cat.'/'.$node)->assertJsonPath('0.allowed', true);
        $field = ['key' => 'mode', 'type' => 'select', 'options' => ['A', 'A'], 'label' => 'Mod'];
        $this->change($this->cat, $node, 'save', ['fields' => [$field]] + $this->category)->assertUnprocessable();
        $this->change($this->cat, $node, 'archive')->assertOk();
        DB::table('inventory_members')->where('workspace_id', 71)->where('user_id', $this->viewer->id)->update(['role' => 'operator']);
        $this->actingAs($this->viewer)->getJson($this->cat)->assertJsonCount(0, 'nodes');
        $this->change($this->cat, $node, 'restore')->assertForbidden();
    }
}
