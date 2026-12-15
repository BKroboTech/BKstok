<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeviceTrustTest extends TestCase
{
    public function test_admin_revokes_only_one_inventory_and_viewer_cannot_manage_devices(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate')->assertSuccessful();
        $admin = User::factory()->create()->refresh();
        $user = User::factory()->create()->refresh();
        foreach ([1, 2] as $id) {
            DB::table('workspaces')->insert(['id' => $id, 'name' => "W$id"]);
            DB::table('inventories')->insert(['id' => $id, 'workspace_id' => $id, 'name' => "I$id"]);
            foreach ([$admin, $user] as $person) {
                if ($id === 2 && $person === $admin) {
                    continue;
                }
                $row = ['user_id' => $person->id, 'workspace_id' => $id];
                DB::table('workspace_members')->insert($row);
                DB::table('inventory_members')->insert($row + ['inventory_id' => $id, 'role' => $person === $admin ? 'admin' : 'viewer']);
            }
        }
        $device = DB::table('trusted_devices')->insertGetId(['user_id' => $user->id, 'label' => 'Mobil',
            'digest' => hash('sha256', 'local-fixture'), 'signed_at' => 123, 'version' => $user->session_version, 'last_used' => now()]);
        foreach ([1, 2] as $id) {
            DB::table('device_grants')->insert(['device_id' => $device, 'inventory_id' => $id, 'workspace_id' => $id, 'user_id' => $user->id]);
        }
        $path = '/api/workspaces/1/inventories/1/members';
        $data = ['action' => 'device', 'device' => $device];
        $this->actingAs($user)->patchJson("$path/$admin->id", $data)->assertForbidden();
        $this->actingAs($admin)->getJson($path)->assertOk()->assertJsonFragment(['label' => 'Mobil']);
        $this->patchJson("$path/$user->id", $data)->assertNoContent();
        $this->actingAs($user)->withCookie('bk_device', 'local-fixture')->withCredentials()
            ->withSession(['device_id' => $device, 'signed_at' => 123, 'version' => $user->session_version])
            ->getJson('/api/inventories')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', 2);
    }
}
