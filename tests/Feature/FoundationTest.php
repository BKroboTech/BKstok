<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    private string $url = '/api/workspaces/1/inventories/11';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bkstok_test', DB::connection()->getDatabaseName());
        $this->user = User::factory()->create()->refresh();
        $other = User::factory()->create()->refresh();
        foreach ([1 => $this->user, 2 => $other] as $id => $user) {
            DB::table('workspaces')->insert(['id' => $id, 'name' => "Workspace $id"]);
            DB::table('workspace_members')->insert(['workspace_id' => $id, 'user_id' => $user->id]);
            DB::table('inventories')->insert(['id' => $id * 11, 'name' => "Inventory $id", 'workspace_id' => $id]);
            DB::table('inventory_members')->insert(['workspace_id' => $id, 'user_id' => $user->id, 'inventory_id' => $id * 11, 'role' => 'viewer']);
        }
    }

    public function test_private_shell_and_logout_never_cache(): void
    {
        $proof = bin2hex(random_bytes(32));
        $this->actingAs($this->user)->withSession(['tab_hash' => hash('sha256', $proof)]);
        foreach (['/', '/api/inventories', $this->url] as $url) {
            if ($url === '/api/inventories') {
                $this->getJson($url)->assertUnauthorized();
                $this->postJson('/tab/open', ['proof' => $proof])->assertOk();
            }
            $response = $this->get($url)->assertOk();
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        }
        $this->postJson('/logout')->assertNoContent();
        $this->assertGuest();
        $this->getJson('/api/inventories')->assertUnauthorized();
    }

    public function test_login_logout_and_disabled_account(): void
    {
        $this->getJson('/api/inventories')->assertUnauthorized();
        $credentials = ['username' => $this->user->username, 'password' => 'password'];
        $this->postJson('/login', ['password' => 'wrong'] + $credentials)->assertUnauthorized();
        $this->postJson('/login', $credentials)->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->user->active = false;
        $this->user->save();
        $this->postJson('/login', $credentials)->assertUnauthorized();
        $this->actingAs($this->user)->getJson('/api/inventories')->assertUnauthorized();
    }

    public function test_viewer_and_foreign_tenant(): void
    {
        $this->actingAs($this->user)->getJson('/api/inventories')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', 11);
        $this->getJson($this->url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->patchJson($this->url, ['name' => 'X'])->assertForbidden();
        foreach (['2/inventories/22', '1/inventories/22', '2/inventories/11'] as $path) {
            $this->getJson('/api/workspaces/'.$path)->assertNotFound();
            $this->patchJson('/api/workspaces/'.$path, ['name' => 'X'])->assertNotFound();
        }
        $this->assertDatabaseMissing('inventories', ['name' => 'X']);
    }

    public function test_role_is_checked_for_each_inventory(): void
    {
        $this->actingAs($this->user);
        $member = DB::table('inventory_members')->where('user_id', $this->user->id)->where('workspace_id', 1)->where('inventory_id', 11);
        $member->update(['role' => 'operator']);
        $this->patchJson($this->url, ['name' => 'X'])->assertForbidden();
        $member->update(['role' => 'admin']);
        $this->patchJson($this->url, ['name' => 'X'])->assertNoContent();
        $this->assertDatabaseHas('inventories', ['id' => 11, 'name' => 'X']);
        $this->assertDatabaseHas('inventory_audit', ['inventory_id' => 11, 'action' => 'inventory_rename', 'success' => true]);
        $member->delete();
        $this->getJson($this->url)->assertNotFound();
    }

    public function test_foreign_inventory_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        DB::table('inventory_members')->insert(['workspace_id' => 1, 'inventory_id' => 22, 'user_id' => $this->user->id, 'role' => 'admin']);
    }

    public function test_missing_workspace_membership_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        DB::table('inventory_members')->insert(['workspace_id' => 2, 'inventory_id' => 22, 'user_id' => $this->user->id, 'role' => 'viewer']);
    }
}
