<?php

namespace Tests\Feature;

use App\Models\InventoryVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class VaultIntegrityTest extends TestCase
{
    public function test_rehearsal_requires_local_stock_references_and_nonnegative_balances(): void
    {
        config(['database.default' => 'fixture', 'database.connections.fixture' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        Storage::fake('local');
        // Deliberately omit foreign keys so a damaged source can be simulated.
        DB::statement('CREATE TABLE inventories(id INTEGER, workspace_id INTEGER, name TEXT)');
        DB::statement("INSERT INTO inventories VALUES (2,1,'Fixture')");
        foreach (InventoryVault::TABLES as $table) {
            $extra = match ($table) {
                'stock_balances' => ',product_id INTEGER,location_id INTEGER,device_id INTEGER,available TEXT,faulty TEXT,reserved TEXT,loaned TEXT',
                'product_instances' => ',product_id INTEGER',
                default => '',
            };
            DB::statement("CREATE TABLE $table (id INTEGER,workspace_id INTEGER,inventory_id INTEGER$extra)");
        }
        DB::statement('INSERT INTO products VALUES (4,1,2),(5,1,2)');
        DB::statement('INSERT INTO locations VALUES (6,1,2),(7,1,3)');
        DB::statement('INSERT INTO product_instances VALUES (8,1,2,4),(9,1,2,5)');
        DB::statement('INSERT INTO stock_balances VALUES (1,1,2,4,6,8,1,0,0,0)');
        $scope = ['workspace_id' => 1, 'inventory_id' => 2];
        $password = bin2hex(random_bytes(20));
        foreach ([[6,8,'1'], [7,8,'1'], [6,9,'1'], [6,8,'-0.0001']] as $index => [$location,$device,$amount]) {
            DB::table('stock_balances')->where($scope)->update(['location_id' => $location, 'device_id' => $device, 'available' => $amount]);
            $vault = new InventoryVault($scope);
            $vault->create($password, 'fixture.bksafe');
            $stream = Storage::disk('local')->readStream('fixture.bksafe');
            try {
                $result = $vault->restore($stream, $password);
                $this->assertSame(0, $index);
                $this->assertSame(2, $result['products']);
            } catch (ValidationException $error) {
                $this->assertNotSame(0, $index);
                $this->assertArrayHasKey('structure', $error->errors());
            } finally {
                fclose($stream);
            }
            $this->assertSame(2, DB::table('locations')->count());
        }
    }
}
