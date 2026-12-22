<?php

namespace Tests\Feature;

use App\Models\SystemVault;
use App\Models\User;
use App\Models\VaultSchedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use DatabaseTransactions;

    private string $url = '/api/workspaces/81/inventories/81/reports';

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

    public function test_reports_and_exports_enforce_scope(): void
    {
        $this->getJson($this->url.'?category=81')->assertOk()->assertJsonPath('rows.0.owned', '0.0000')->assertJsonPath('missing', 1);
        $this->getJson($this->url.'?category=82')->assertNotFound();
        $this->getJson(str_replace('inventories/81', 'inventories/82', $this->url))->assertNotFound();
        DB::table('products')->where($this->scope)->where('id', $this->id)->update(['name' => '=1+1']);
        $this->getJson($this->url.'?format=json')->assertJsonPath('0.name', '=1+1');
        $this->assertStringContainsString("'=1+1", $this->get($this->url.'?format=csv')->assertOk()->getContent());
        foreach (['tr' => 'Ürün adı', 'de' => 'Produktname', 'en' => 'Product name'] as $lang => $label) {
            $csv = $this->get($this->url.'?format=csv&lang='.$lang)->assertOk()->getContent();
            $this->assertStringContainsString($label, $csv);
            $this->assertStringContainsString("'=1+1", $csv);
        }
        $xlsx = $this->get($this->url.'?format=xlsx')->assertOk()->getContent();
        $file = tmpfile();
        fwrite($file, $xlsx);
        fflush($file);
        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open(stream_get_meta_data($file)['uri'], \ZipArchive::RDONLY));
            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertNotFalse(simplexml_load_string($xml));
            $this->assertStringContainsString('=1+1', $xml);
            $this->assertStringNotContainsString('<f>', $xml);
            $zip->close();
        } finally {
            fclose($file);
        }
        $this->actingAs($this->viewer)->getJson($this->url)->assertForbidden();
        $member = $this->scope + ['user_id' => $this->viewer->id];
        DB::table('inventory_members')->where($member)->update(['role' => 'operator', 'abilities' => '["report"]']);
        $this->getJson($this->url)->assertOk()->assertJsonCount(0, 'rows');
        DB::table('categories_access')->insert($member + ['node_id' => 81]);
        $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'rows')->assertJsonMissingPath('rows.0.unit_price');
        $this->getJson($this->url.'?format=csv')->assertForbidden();
        $this->assertDatabaseHas('inventory_audit', $this->scope + ['action' => 'report_export', 'success' => false]);
    }

    public function test_currency_totals(): void
    {
        $base = '/api/workspaces/81/inventories/81/';
        foreach ([$this->id, $this->product('quantity', 'adet')] as $i => $id) {
            foreach ([1, 2] as $v) {
                $this->patchJson($base.'products/'.$id, ['action' => 'purchase', 'version' => $v, 'purchased_on' => '2026-01-0'.$v, 'quantity' => '3', 'unit_price' => $v === 1 ? '10' : '0.1234', 'supplier' => 'Fixture', 'currency' => $i ? 'EUR' : 'TRY', 'request_id' => (string) Str::uuid()])->assertOk();
            }
            $this->postJson($base.'stock', ['request_id' => (string) Str::uuid(), 'lines' => [['action' => 'in', 'quantity' => '3', 'location_id' => 81, 'product_id' => $id, 'reason' => 'Fixture']]])->assertNoContent();
        }
        $this->getJson($this->url)->assertJsonPath('totals.EUR', '0.37020000')->assertJsonPath('totals.TRY', '0.37020000');
    }

    public function test_monitor_controls_notifications_and_tenant_boundaries(): void
    {
        $url = '/api/workspaces/81/inventories/81/vault';
        $password = Str::random(30);
        $this->admin->forceFill(['password' => $password])->save();
        $body = ['action' => 'monitor', 'current_password' => $password, 'paused' => true, 'warning_mib' => 1];
        $at = Carbon::parse('2026-11-01 02:00:00', 'Europe/Istanbul');
        $this->travelTo($at);
        $this->actingAs($this->viewer)->postJson($url, $body)->assertForbidden();
        $this->actingAs($this->admin)->postJson($url, ['current_password' => 'invalid'] + $body)->assertForbidden();
        $this->postJson($url, ['warning_mib' => 0] + $body)->assertUnprocessable();
        $this->postJson(str_replace('/81/vault', '/82/vault', $url), $body)->assertNotFound();
        $this->assertDatabaseCount('vault_monitors', 0);
        $this->postJson($url, $body)->assertNoContent();
        $plan = $this->scope + ['actor_id' => $this->admin->id, 'password' => Str::random(40)];
        VaultSchedule::run($plan, $at->copy()->addHours(3));
        $this->assertDatabaseCount('vault_cycles', 0);
        $this->getJson($url)->assertJsonPath('monitor.paused', true);
        $body['paused'] = false;
        $this->postJson($url, $body)->assertNoContent();
        $this->travelTo($at->copy()->addMinutes(74));
        $this->getJson($url)->assertJsonCount(0, 'monitor.missed');
        $this->travelTo($at->copy()->addMinutes(75));
        $this->getJson($url)->assertJsonPath('monitor.missed.0.cycle', 'daily');
        $this->travelTo($at->copy()->addHours(3));
        $this->getJson($url)->assertJsonCount(3, 'monitor.missed');
        VaultSchedule::run($plan, now());
        $this->getJson($url)->assertJsonCount(0, 'monitor.missed')->assertJsonPath('monitor.capacity', false);
        $disk = Storage::disk('local');
        $disk->put('backups/81/82/private.bksafe', str_repeat('a', 1048576));
        $this->getJson($url)->assertJsonPath('monitor.unlisted', 0)->assertJsonPath('monitor.capacity', false);
        $disk->put('backups/81/81/unlisted.bksafe', str_repeat('a', 1048576));
        $this->travelTo($at->copy()->addDays(31));
        $this->getJson($url)->assertJsonPath('monitor.capacity', true)->assertJsonPath('monitor.unlisted', 1)->assertJsonPath('monitor.expiredCount', 1);
        $this->assertCount(4, $disk->files('backups/81/81'));
        DB::table('inventory_audit')->insert($this->scope + ['actor_id' => $this->admin->id, 'action' => 'vault_auto', 'success' => false]);
        $this->getJson($url)->assertJsonPath('monitor.last.success', 0);
        $this->assertDatabaseHas('inventory_audit', $this->scope + ['action' => 'vault_monitor', 'success' => true]);
    }

    public function test_remote_replication_is_opt_in_scoped_and_verified(): void
    {
        $at = Carbon::parse('2026-11-02 03:30:00', 'Europe/Istanbul');
        $remote = Storage::fake('vault_remote');
        $plan = $this->scope + ['actor_id' => $this->admin->id, 'password' => Str::random(48)];
        VaultSchedule::run($plan, $at);
        $this->assertSame([], $remote->allFiles());
        $plan['remote'] = true;
        config(['filesystems.disks.vault_remote.host' => 'example.com',
            'filesystems.disks.vault_remote.username' => 'fixture',
            'filesystems.disks.vault_remote.privateKey' => 'fixture',
            'filesystems.disks.vault_remote.hostFingerprint' => 'SHA256:'.str_repeat('A', 43)]);
        VaultSchedule::run($plan, $at);
        VaultSchedule::run($plan, $at);
        $files = $remote->allFiles();
        $this->assertCount(1, $files);
        $path = $files[0];
        $this->assertStringStartsWith('backups/81/81/', $path);
        $this->assertStringEndsWith('.bksafe', $path);
        $this->assertSame(Storage::disk('local')->get($path), $remote->get($path));
        $this->assertStringNotContainsString($plan['password'], $remote->get($path));
        $remote->put($path, 'corrupt');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        VaultSchedule::run($plan, $at);
    }

    public function test_scheduled_vault_verifies_once_and_requires_active_admin(): void
    {
        $at = Carbon::parse('2026-11-01 04:00:00', 'Europe/Istanbul');
        $this->assertSame([], VaultSchedule::due($at->copy()->subMinutes(61)));
        $this->assertSame(['daily'], array_keys(VaultSchedule::due($at->copy()->subHour())));
        $this->travelTo($at);
        config(['vault.plan_file' => null]);
        $this->artisan('bkstok:vault-due')->assertSuccessful();
        $this->assertDatabaseCount('vault_cycles', 0);
        $key = Str::random(48);
        $file = tmpfile();
        try {
            $plan = $this->scope + ['actor_id' => $this->admin->id, 'password' => $key];
            fwrite($file, json_encode([['actor_id' => $this->viewer->id] + $plan, ['password' => 'short'] + $plan, $plan]));
            fflush($file);
            config(['vault.plan_file' => stream_get_meta_data($file)['uri']]);
            $this->artisan('bkstok:vault-due')->expectsOutput('Başarısız yedek planı sayısı 2')->assertExitCode(1);
            rewind($file);
            fwrite($file, str_pad(json_encode([$plan]), fstat($file)['size']));
            fflush($file);
            $this->artisan('bkstok:vault-due')->assertSuccessful();
        } finally {
            fclose($file);
        }
        $this->assertDatabaseCount('vault_cycles', 3);
        $this->assertDatabaseHas('inventory_audit', $this->scope + ['action' => 'vault_auto', 'success' => false]);
        foreach (['daily' => '2026-12-01', 'weekly' => '2026-12-27', 'monthly' => '2027-11-01'] as $cycle => $until) {
            $this->assertDatabaseHas('vault_cycles', $this->scope + ['cycle' => $cycle, 'retain_until' => $until]);
        }
        $url = '/api/workspaces/81/inventories/81/vault';
        $history = $this->getJson($url)->assertOk()->assertJsonCount(3, 'archives')->assertJsonPath('missing', 0);
        $this->assertStringNotContainsString($key, $history->getContent());
        $password = Str::random(24);
        $this->admin->forceFill(['password' => $password])->save();
        $data = ['action' => 'verify', 'reference' => $history->json('archives.0.reference'), 'current_password' => $password, 'backup_password' => $key, 'confirmed' => true];
        $this->postJson($url, $data)->assertOk()->assertJsonPath('products', 1);
        $this->actingAs($this->viewer)->postJson($url, $data)->assertForbidden();
        $this->assertDatabaseCount('products', 1);
        $this->assertCount(3, Storage::disk('local')->allFiles('backups'));
    }

    public function test_system_archive_and_isolated_mariadb_restore(): void
    {
        $base = '/api/workspaces/81/inventories/81/';
        $this->postJson($base.'media/product/'.$this->id, ['kind' => 'photo', 'file' => UploadedFile::fake()->image('fixture.png', 32, 32)])->assertCreated();
        $this->postJson($base.'stock', ['request_id' => (string) Str::uuid(), 'lines' => [['action' => 'in', 'quantity' => '3', 'location_id' => 81, 'product_id' => $this->id, 'reason' => 'Fixture']]])->assertNoContent();
        DB::table('inventories')->insert(['id' => 82, 'workspace_id' => 81, 'name' => 'Other inventory']);
        DB::table('locations')->where($this->scope)->where('id', 81)->update(['parent_id' => 82]);
        $disk = Storage::disk('local');
        $secret = Str::random(32);
        $this->viewer->forceFill(['otp_secret' => $secret, 'remember_token' => Str::random(40)])->save();
        $vault = new SystemVault;
        $password = Str::random(40);
        DB::table('vault_monitors')->insert($this->scope + ['since' => now()->timestamp, 'paused' => true, 'warning_mib' => 50]);
        $summary = $vault->create($password);
        $this->assertSame(4, $summary['files']);
        $id = $summary['id'];
        $path = "system/$id.bksafe";
        $bytes = $disk->get($path);
        $this->assertStringNotContainsString('Other inventory', $bytes);
        $this->assertStringNotContainsString($password, $bytes);
        $reject = function ($db, $key) use ($vault, $id) {
            try {
                $vault->restore($id, $key, $db);
                $this->fail('Unsafe restore accepted');
            } catch (\RuntimeException $e) {
                $this->assertSame('Sistem arşivi, ortam veya hedef doğrulanamadı.', $e->getMessage());
            }
        };
        $reject(DB::connection(), $password);
        if (! getenv('BKSTOK_TEST_RESTORE_DB')) {
            return;
        }
        $config = config('database.connections.mysql');
        $config['database'] = getenv('BKSTOK_TEST_RESTORE_DB');
        $config['username'] = getenv('BKSTOK_TEST_RESTORE_USER');
        $config['password'] = getenv('BKSTOK_TEST_RESTORE_PASSWORD');
        $config['url'] = null;
        $target = DB::build($config);
        $this->assertSame(DB::table('migrations')->orderBy('migration')->pluck('migration')->all(), $target->table('migrations')->orderBy('migration')->pluck('migration')->all());
        $this->assertSame(1, (int) $target->scalar('SELECT @@session.foreign_key_checks'));
        try {
            $target->statement('SET SESSION foreign_key_checks = 0');
            $reject($target, $password);
        } finally {
            $target->statement('SET SESSION foreign_key_checks = 1');
        }
        $this->assertSame(0, $target->table('restore_receipts')->count());
        $this->assertSame(0, $target->table('users')->count());
        $this->assertSame([], $disk->allFiles('restores'));
        $reject($target, Str::random(40));
        $appKey = config('app.key');
        try {
            config(['app.key' => Str::random(32)]);
            $reject($target, $password);
        } finally {
            config(['app.key' => $appKey]);
        }
        $tampered = $bytes;
        $tampered[strlen($bytes) - 1] = chr(ord($tampered[strlen($bytes) - 1]) ^ 1);
        $disk->put($path, $tampered);
        $reject($target, $password);
        $this->assertSame(0, $target->table('media_files')->count());
        $this->assertSame([], $disk->allFiles('restores'));
        $disk->put($path, substr($bytes, 0, -1));
        $reject($target, $password);
        $this->assertSame(0, $target->table('users')->count());
        $this->assertSame(0, $target->table('stock_movements')->count());
        $this->assertSame([], $disk->allFiles('restores'));
        $disk->put($path, $bytes);
        $result = $vault->restore($id, $password, $target);
        $target->disconnect();
        $target = DB::build($config);
        $this->assertSame($summary['rows'], $result['rows']);
        $this->assertSame('3.0000', $target->table('stock_balances')->where($this->scope)->value('available'));
        $this->assertSame(82, $target->table('locations')->where('id', 81)->value('parent_id'));
        $this->assertSame('Other inventory', $target->table('inventories')->where('id', 82)->value('name'));
        $restoredUser = $target->table('users')->find($this->viewer->id);
        $this->assertSame($secret, Crypt::decryptString($restoredUser->otp_secret));
        $this->assertNull($restoredUser->remember_token);
        $this->assertSame($this->viewer->session_version + 1, $restoredUser->session_version);
        $this->assertSame(0, $target->table('sessions')->count());
        $this->assertSame(50, $target->table('vault_monitors')->where($this->scope)->value('warning_mib'));
        $this->assertSame(1, $target->table('restore_receipts')->count());
        $receipt = $target->table('restore_receipts')->where('id', $result['receipt'])->firstOrFail();
        $this->assertSame($id, $receipt->archive_id);
        $this->assertSame(hash('sha256', $bytes), $receipt->sha256);
        $this->assertSame($summary['rows'], $receipt->row_count);
        $this->assertSame($summary['files'], $receipt->file_count);
        $this->assertSame(82, $target->table('locations')->where($this->scope)->where('id', 81)->value('parent_id'));
        foreach ($disk->allFiles('media') as $file) {
            $this->assertSame($disk->get($file), $disk->get("restores/{$result['receipt']}/$file"));
        }
        $reject($target, $password);
        $this->assertSame(1, $target->table('stock_movements')->count());
        $this->assertDatabaseCount('restore_receipts', 0);
        $target->disconnect();
    }

    public function test_restore_rehearsal(): void
    {
        $base = '/api/workspaces/81/inventories/81/';
        $url = $base.'vault';
        $this->postJson($base.'media/product/'.$this->id, ['kind' => 'photo', 'file' => UploadedFile::fake()->image('private-fixture.png', 32, 32)])->assertCreated();
        $password = Str::random(30);
        $pass = Str::random(30);
        $this->admin->forceFill(['password' => $password])->save();
        $auth = ['current_password' => $password, 'backup_password' => $pass, 'confirmation' => $pass, 'confirmed' => true];
        $this->postJson($url, ['action' => 'create', 'current_password' => 'wrong'] + $auth)->assertForbidden();
        $id = $this->postJson($url, ['action' => 'create'] + $auth)->assertOk()->assertJsonPath('files', 4)->json('reference');
        $bytes = Storage::disk('local')->get("backups/81/81/$id.bksafe");
        $this->assertStringNotContainsString('private-fixture.png', $bytes);
        $this->product('quantity', 'adet');
        $verify = ['action' => 'verify', 'reference' => $id] + $auth;
        $this->postJson($url, $verify)->assertOk()->assertJsonPath('products', 1)->assertJsonPath('files', 4);
        $this->assertDatabaseCount('products', 2);
        $this->postJson($url, ['backup_password' => Str::random(25)] + $verify)->assertUnprocessable();
        $this->postJson($url, ['confirmed' => false] + $verify)->assertUnprocessable();
        $this->postJson($url, ['action' => 'upload', 'archive' => UploadedFile::fake()->createWithContent('fixture.bksafe', $bytes)] + $auth)->assertOk();
        $download = $this->postJson($url, ['action' => 'download', 'reference' => $id, 'current_password' => $password])->assertOk();
        $this->assertTrue(hash_equals($bytes, $download->streamedContent()));
        DB::table('inventories')->insert(['id' => 82, 'workspace_id' => 81, 'name' => 'Other fixture']);
        DB::table('inventory_members')->insert(['workspace_id' => 81, 'inventory_id' => 82, 'role' => 'admin', 'user_id' => $this->admin->id]);
        $other = '/api/workspaces/81/inventories/82/vault';
        $this->postJson($other, $verify)->assertNotFound();
        $this->postJson($other, ['action' => 'upload', 'archive' => UploadedFile::fake()->createWithContent('other.bksafe', $bytes)] + $auth)->assertUnprocessable();
        $this->postJson($url, ['action' => 'upload', 'archive' => UploadedFile::fake()->createWithContent('truncated.bksafe', substr($bytes, 0, -1))] + $auth)->assertUnprocessable();
        $bytes[66] = chr(ord($bytes[66]) ^ 1);
        $this->postJson($url, ['action' => 'upload', 'archive' => UploadedFile::fake()->createWithContent('bad.bksafe', $bytes)] + $auth)->assertUnprocessable();
        $this->getJson($url)->assertJsonCount(1, 'archives')->assertJsonPath('missing', 0)->assertJsonPath('used', strlen($bytes))->assertJsonPath('limit', 33554432)->assertJsonPath('originals', fn ($value) => $value > 0);
        Storage::disk('local')->move("backups/81/81/$id.bksafe", 'fixture-moved.bksafe');
        $this->getJson($url)->assertOk()->assertJsonPath('missing', 1)->assertJsonPath('used', 0);
        $this->postJson($url, $verify)->assertNotFound();
        $this->actingAs($this->viewer)->postJson($url, $verify)->assertForbidden();
        $this->getJson($url)->assertForbidden();
    }
}
