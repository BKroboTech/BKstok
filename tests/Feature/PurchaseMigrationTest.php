<?php

namespace Tests\Feature;

use App\Models\InventoryVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PurchaseMigrationTest extends TestCase
{
    public function test_upgrade_rollback_and_previous_archive_on_disposable_sqlite(): void
    {
        config(['database.connections.rehearsal' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('rehearsal');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Storage::fake('local');
        $path = database_path('migrations/2026_12_13_000011_purchase_documents.php');
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (basename($file) >= basename($path)) {
                continue;
            }
            (require $file)->up();
        }
        $migration = require $path;
        DB::table('workspaces')->insert(['id' => 1, 'name' => 'Fixture']);
        DB::table('inventories')->insert(['id' => 1, 'workspace_id' => 1, 'name' => 'Fixture']);
        $vault = new InventoryVault(['workspace_id' => 1, 'inventory_id' => 1]);
        $key = Str::random(32);
        $vault->create($key, 'fixture.bksafe');
        $migration->up();
        $this->assertTrue(Schema::hasColumn('media_files', 'purchase_id'));
        $this->assertTrue(collect(Schema::getForeignKeys('media_files'))->contains('foreign_table', 'purchases'));
        $in = Storage::disk('local')->readStream('fixture.bksafe');
        try {
            $this->assertSame(0, $vault->restore($in, $key)['products']);
        } finally {
            fclose($in);
        }
        $migration->down();
        $this->assertFalse(Schema::hasColumn('media_files', 'purchase_id'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('media_files', 'purchase_id'));
    }
}
