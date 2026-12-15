<?php

namespace Tests\Feature;

use App\Models\InventoryAccess;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use OTPHP\TOTP;
use Symfony\Component\Clock\NativeClock;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $viewer;

    private string $path = '/api/workspaces/31/inventories/31/members';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bkstok_test', DB::connection()->getDatabaseName());
        $this->admin = User::factory()->create()->refresh();
        $this->viewer = User::factory()->create()->refresh();
        foreach ([31, 32] as $id) {
            DB::table('workspaces')->insert(['id' => $id, 'name' => "W$id"]);
            DB::table('inventories')->insert(['id' => $id, 'name' => "I$id", 'workspace_id' => $id]);
            foreach ([$this->viewer, $this->admin] as $user) {
                if ($id === 32 && $user === $this->admin) {
                    continue;
                }
                $row = ['user_id' => $user->id, 'workspace_id' => $id];
                DB::table('workspace_members')->insert($row);
                DB::table('inventory_members')->insert($row + ['inventory_id' => $id, 'role' => $user === $this->admin ? 'admin' : 'viewer']);
            }
        }
    }

    public function test_mobile_resume_requires_current_session_and_membership(): void
    {
        $this->actingAs($this->viewer);
        $token = bin2hex(random_bytes(20));
        $this->withSession(['_token' => $token]);
        $headers = ['X-BK-Resume' => '1'];
        $url = '/api/inventories';
        $this->getJson($url, $headers)->assertStatus(419);
        $this->getJson($url, $headers + ['X-CSRF-TOKEN' => 'stale'])->assertStatus(419);
        $headers['X-CSRF-TOKEN'] = $token;
        $this->getJson($url, $headers)->assertOk()->assertJsonCount(2);
        DB::table('inventory_members')->where('user_id', $this->viewer->id)->where('workspace_id', 32)->where('inventory_id', 32)->delete();
        $this->getJson($url, $headers)->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', 31);
        $this->withSession(['locked' => true])->getJson($url, $headers)->assertStatus(423);
    }

    public function test_personal_login_events_are_private_and_redacted(): void
    {
        $fields = ['username' => $this->viewer->username, 'password' => 'wrong-fixture', 'code' => '123456'];
        $this->postJson('/login', $fields)->assertUnauthorized();
        $this->postJson('/login', ['username' => 'nonexistent-fixture'] + $fields)->assertUnauthorized();
        $this->assertDatabaseCount('account_events', 1);
        $this->postJson('/login', ['password' => 'password'] + $fields)->assertRedirect('/');
        $this->postJson('/api/account', ['action' => 'pin', 'current_password' => 'wrong-fixture', 'pin' => '123456'])->assertForbidden();
        $events = $this->getJson('/api/account')->assertOk()->assertJsonCount(3, 'events')->json('events');
        $this->assertSame(['pin', 'login', 'login'], array_column($events, 'action'));
        $this->assertSame([0, 1, 0], array_map('intval', array_column($events, 'success')));
        $this->assertSame(['action', 'success', 'created_at'], array_keys($events[0]));
        $this->postJson('/logout')->assertNoContent();
        $this->assertDatabaseHas('account_events', ['user_id' => $this->viewer->id, 'action' => 'logout', 'success' => true]);
        $this->actingAs($this->admin)->getJson('/api/account')->assertJsonCount(0, 'events');
        $this->getJson($this->path)->assertJsonCount(0, 'security');
    }

    public function test_inventory_audit_and_grants_are_scoped(): void
    {
        $this->actingAs($this->viewer)->getJson($this->path)->assertForbidden();
        $this->getJson('/api/workspaces/32/inventories/32/members')->assertForbidden();
        $this->getJson('/api/workspaces/31/inventories/32/members')->assertNotFound();
        $this->assertDatabaseCount('inventory_audit', 2);
        $data = $this->actingAs($this->admin)->getJson($this->path)->assertOk()->assertJsonCount(1, 'security')
            ->assertJsonPath('security.0.action', 'access_denied')->assertJsonMissingPath('security.0.reference')->json();
        $people = collect($data['people'])->keyBy('user_id');
        $this->assertSame([], $people[$this->viewer->id]['grants']);
        $this->assertSame([...InventoryAccess::ACTIONS, 'members', 'rename'], $people[$this->admin->id]['grants']);
        $this->getJson('/api/workspaces/32/inventories/32/members')->assertNotFound();
    }

    public function test_every_inventory_action_respects_role_state_and_explicit_grant(): void
    {
        $actions = [...InventoryAccess::ACTIONS, 'members', 'rename', 'unknown'];
        foreach (['admin', 'operator', 'viewer'] as $role) {
            foreach (['active', 'inactive', 'locked'] as $state) {
                foreach ($actions as $grant) {
                    $member = (object) ['role' => $role, 'state' => $state, 'abilities' => json_encode([$grant])];
                    $actual = array_values(array_filter($actions, fn ($key) => InventoryAccess::permits($member, $key)));
                    $expected = match (true) {
                        $state !== 'active' => [],
                        $role === 'admin' => [...InventoryAccess::ACTIONS, 'members', 'rename'],
                        $role === 'operator' && in_array($grant, InventoryAccess::ACTIONS, true) => [$grant],
                        default => [],
                    };
                    $this->assertSame($expected, $actual, "$role/$state/$grant");
                }
            }
        }
    }

    public function test_membership_scope_and_permissions(): void
    {
        $this->actingAs($this->viewer)->getJson($this->path)->assertForbidden();
        $this->postJson($this->path)->assertForbidden();
        $this->actingAs($this->admin)->getJson('/api/workspaces/32/inventories/32/members')->assertNotFound();
        $this->getJson($this->path)->assertJsonCount(2, 'people')->assertJsonMissingPath('people.0.email');
        $this->patchJson($this->path.'/'.$this->admin->id, ['action' => 'revoke'])->assertForbidden();
        $url = $this->path.'/'.$this->viewer->id;
        $edit = ['action' => 'edit', 'role' => 'operator', 'state' => 'active'];
        $this->patchJson($url, $edit + ['abilities' => ['members']])->assertUnprocessable();
        $this->patchJson($url, $edit + ['abilities' => ['report']])->assertNoContent();
        $member = DB::table('inventory_members')->where('workspace_id', 31)->where('user_id', $this->viewer->id)->first();
        $this->assertTrue(InventoryAccess::permits($member, 'report'));
        $this->assertFalse(InventoryAccess::permits($member, 'export'));
        $this->assertFalse(InventoryAccess::permits($member, 'members'));
        $this->patchJson($url, ['state' => 'locked'] + $edit)->assertNoContent();
        $this->assertDatabaseCount('membership_events', 2);
        $this->actingAs($this->viewer)->getJson('/api/inventories')->assertJsonCount(1)->assertJsonPath('0.id', 32);
    }

    public function test_create_and_mandatory_password_change(): void
    {
        $data = ['name' => 'Fixture', 'username' => 'fixture', 'email' => 'test@example.invalid', 'role' => 'viewer', 'state' => 'active', 'password' => 'FixtureOnly-123'];
        $this->actingAs($this->admin)->postJson($this->path, $data)->assertNoContent();
        $this->postJson($this->path, $data)->assertUnprocessable();
        $this->post('/logout');
        $this->postJson('/login', $data)->assertRedirect('/');
        $this->getJson('/api/inventories')->assertStatus(428);
        $this->postJson('/api/account', ['action' => 'password', 'current_password' => $data['password'], 'password' => 'SecondFixture-123'])->assertNoContent();
        $this->getJson('/api/inventories')->assertJsonCount(1);
    }

    public function test_recovery_replaces_device_only_after_confirmation(): void
    {
        $this->actingAs($this->viewer);
        $current = ['current_password' => 'password'];
        $old = $this->postJson('/api/account', $current + ['action' => 'setup'])->json('secret');
        $codes = $this->postJson('/api/account', $current + ['action' => 'enable', 'code' => TOTP::createFromSecret($old, new NativeClock)->now()])->assertOk()->json('codes');
        $this->assertCount(8, array_unique($codes));
        $user = $this->viewer->fresh();
        $this->assertStringNotContainsString($codes[0], $user->getRawOriginal('recovery_hashes'));
        $this->assertArrayNotHasKey('recovery_hashes', $user->toArray());
        $this->post('/logout');
        $credentials = ['username' => $user->username, 'password' => 'password', 'recovery_code' => $codes[0]];
        $start = $credentials + ['recovery' => 'start'];
        $this->postJson('/login', ['password' => 'wrong'] + $start)->assertUnauthorized();
        $secret = $this->postJson('/login', $start)->assertStatus(202)->json('secret');
        $this->assertGuest();
        $this->assertNotSame($old, $secret);
        $finish = $credentials + ['recovery' => 'confirm'];
        $this->postJson('/login', $finish + ['code' => 'bad'])->assertUnauthorized();
        $this->assertSame($old, $user->fresh()->otp_secret);
        $this->assertGuest();
        $this->postJson('/login', $finish + ['code' => TOTP::createFromSecret($secret, new NativeClock)->now()])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertSame($secret, $user->fresh()->otp_secret);
        $this->assertSame($user->session_version + 1, $user->fresh()->session_version);
        $status = $this->getJson('/api/account')->assertOk()->assertJsonPath('remaining', 7);
        $this->assertStringNotContainsString($codes[0], $status->getContent());
        $this->assertDatabaseHas('account_events', ['user_id' => $user->id, 'action' => 'recover', 'success' => true]);
        $this->post('/logout');
        $this->postJson('/login', $start)->assertUnauthorized();
    }

    public function test_renew_and_disable_revoke_old_codes(): void
    {
        $this->actingAs($this->viewer);
        $current = ['current_password' => 'password'];
        $secret = $this->postJson('/api/account', $current + ['action' => 'setup'])->json('secret');
        $otp = TOTP::createFromSecret($secret, new NativeClock);
        $codes = $this->postJson('/api/account', $current + ['action' => 'enable', 'code' => $otp->now()])->json('codes');
        $this->actingAs($this->viewer->fresh());
        $this->postJson('/api/account', $current + ['action' => 'renew', 'code' => $codes[0]])->assertUnauthorized();
        $this->viewer->fresh()->forceFill(['otp_step' => 0])->save();
        $fresh = $this->postJson('/api/account', $current + ['action' => 'renew', 'code' => $otp->now()])->assertOk()->json('codes');
        $this->assertEmpty(array_intersect($fresh, $codes));
        $this->assertNotContains(hash('sha256', $codes[0]), $this->viewer->fresh()->recovery_hashes);
        $this->viewer->fresh()->forceFill(['otp_step' => 0])->save();
        $this->actingAs($this->viewer->fresh());
        $this->postJson('/api/account', $current + ['action' => 'disable', 'code' => $otp->now()])->assertNoContent();
        $this->assertNull($this->viewer->fresh()->recovery_hashes);
    }

    public function test_pin_and_totp(): void
    {
        $this->actingAs($this->viewer);
        $current = ['current_password' => 'password'];
        $this->postJson('/api/account', $current + ['action' => 'pin', 'pin' => '395741'])->assertNoContent();
        $this->postJson('/api/account', ['action' => 'lock'])->assertNoContent();
        $this->getJson('/api/inventories')->assertStatus(423);
        $this->postJson('/api/account', ['action' => 'unlock', 'pin' => '123456'])->assertForbidden();
        $this->postJson('/api/account', ['action' => 'unlock', 'pin' => '395741'])->assertNoContent();
        $secret = $this->postJson('/api/account', $current + ['action' => 'setup'])->assertOk()->json('secret');
        $otp = TOTP::createFromSecret($secret, new NativeClock);
        $this->postJson('/api/account', $current + ['action' => 'enable', 'code' => $otp->now()])->assertOk()->assertJsonCount(8, 'codes');
        $this->assertNotSame($secret, $this->viewer->fresh()->getRawOriginal('otp_secret'));
        $this->post('/logout');
        $login = ['username' => $this->viewer->username, 'password' => 'password'];
        $this->postJson('/login', $login)->assertUnauthorized();
        $this->viewer->fresh()->forceFill(['otp_step' => 0])->save();
        $code = $otp->now();
        $this->postJson('/login', $login + ['code' => $code])->assertRedirect('/');
        $this->post('/logout');
        $this->postJson('/login', $login + ['code' => $code])->assertUnauthorized();
    }

    public function test_revoke_only_one_inventory(): void
    {
        $this->actingAs($this->admin)->patchJson($this->path.'/'.$this->viewer->id, ['action' => 'revoke'])->assertNoContent();
        $this->actingAs($this->viewer)->getJson('/api/inventories')->assertJsonCount(1)->assertJsonPath('0.id', 32);
        $this->post('/logout');
        $this->postJson('/login', ['username' => $this->viewer->username, 'password' => 'password'])->assertRedirect('/');
        $this->getJson('/api/inventories')->assertJsonCount(2);
    }

    public function test_reset_link_is_single_use(): void
    {
        Notification::fake();
        $this->actingAs($this->admin)->patchJson($this->path.'/'.$this->viewer->id, ['action' => 'reset'])->assertNoContent();
        $notification = Notification::sent($this->viewer, ResetPassword::class)->first();
        $this->assertNotNull($notification);
        $this->post('/logout');
        $reset = ['email' => $this->viewer->email, 'password' => 'Changed-123456', 'token' => $notification->token];
        $this->postJson('/reset', $reset)->assertNoContent();
        $this->postJson('/reset', $reset)->assertUnprocessable();
        $this->actingAs($this->viewer->fresh())->getJson('/api/inventories')->assertUnauthorized();
    }

    public function test_own_device_control_never_exposes_session_ids(): void
    {
        config(['session.driver' => 'database']);
        foreach (['mine' => $this->admin, 'theirs' => $this->viewer] as $id => $owner) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        }
        $result = $this->actingAs($this->admin)->getJson('/api/account')->assertOk()->assertJsonCount(1, 'devices')->assertJsonMissingPath('devices.0.id');
        $payload = ['action' => 'terminate', 'current_password' => 'password'];
        $this->postJson('/api/account', $payload + ['key' => hash_hmac('sha256', 'theirs', config('app.key'))])->assertNotFound();
        $this->postJson('/api/account', $payload + ['key' => $result->json('devices.0.key')])->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'mine']);
        $this->assertDatabaseHas('sessions', ['id' => 'theirs']);
    }

    public function test_head_is_read_only_and_operator_cannot_manage(): void
    {
        $this->actingAs($this->admin)->json('HEAD', $this->path)->assertOk();
        $this->assertDatabaseCount('membership_events', 0);
        DB::table('inventory_members')->where('workspace_id', 31)->where('user_id', $this->viewer->id)->update(['role' => 'operator']);
        $this->actingAs($this->viewer)->getJson($this->path)->assertForbidden();
        $this->patchJson($this->path.'/'.$this->admin->id, ['action' => 'revoke'])->assertForbidden();
    }
}
