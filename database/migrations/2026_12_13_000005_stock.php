<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $scope = ['workspace_id', 'inventory_id'];
        $product = [...$scope, 'product_id'];
        Schema::table('purchases', fn (Blueprint $t) => $t->unique([...$product, 'id'], 'purchase_scope_key'));
        foreach (['stock_requests', 'stock_rules', 'stock_balances', 'stock_counts', 'stock_movements'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table, $scope, $product) {
                $t->id();
                foreach ($scope as $col) {
                    $t->unsignedBigInteger($col);
                }
                if ($table === 'stock_requests') {
                    $t->foreign($scope)->references(['workspace_id', 'id'])->on('inventories');
                    $t->uuid('request_id');
                    $t->unique([...$scope, 'request_id'], 'stock_retry');
                    $t->string('fingerprint', 64);
                    $t->foreignId('actor_id')->constrained('users');
                    $t->timestamp('created_at')->useCurrent();

                    return;
                }
                $t->unsignedBigInteger('product_id');
                $t->foreign($product, $table.'_product')->references([...$scope, 'id'])->on('products');
                if ($table === 'stock_rules') {
                    $t->unique($product, 'rule_scope');
                    foreach (['critical', 'minimum', 'target', 'maximum', 'pack_size'] as $col) {
                        $t->decimal($col, 18, 4)->nullable();
                    }

                    return;
                }
                $t->unsignedBigInteger('device_id')->nullable();
                $t->foreign([...$product, 'device_id'], $table.'_device')->references([...$product, 'id'])->on('product_instances');
                if ($table !== 'stock_movements') {
                    $t->unsignedBigInteger('location_id');
                    $t->foreign([...$scope, 'location_id'], $table.'_place')->references([...$scope, 'id'])->on('locations');
                }
                if ($table === 'stock_balances') {
                    $t->string('slot', 32);
                    $t->unique([...$product, 'slot'], 'balance_slot');
                    $t->unique([...$product, 'device_id'], 'balance_device');
                    foreach (['available', 'faulty', 'reserved', 'loaned'] as $bucket) {
                        $t->decimal($bucket, 18, 4)->unsigned()->default(0);
                    }

                    return;
                }
                $t->foreignId('actor_id')->constrained('users');
                $t->uuid('request_id');
                $t->foreign([...$scope, 'request_id'], $table.'_request')->references([...$scope, 'request_id'])->on('stock_requests');
                $t->unsignedBigInteger('number');
                $t->unique([...$scope, 'number'], $table.'_num');
                $t->unique([...$product, 'id'], $table.'_scope');
                $t->timestamp('created_at')->useCurrent();
                $t->string('reason', 255);
                if ($table === 'stock_counts') {
                    $t->unsignedBigInteger('cutoff');
                    $t->decimal('expected', 18, 4);
                    $t->decimal('observed', 18, 4);
                    $t->decimal('difference', 18, 4);
                    $t->enum('status', ['pending', 'approved', 'rejected', 'matched']);
                    $t->foreignId('reviewer_id')->nullable()->constrained('users');
                    $t->timestamp('reviewed_at')->nullable();

                    return;
                }
                $t->string('action', 24);
                $t->string('unit', 24);
                $t->decimal('quantity', 18, 4);
                $t->string('document', 120)->nullable();
                foreach (['source', 'destination'] as $side) {
                    $t->unsignedBigInteger($side.'_id')->nullable();
                    $t->foreign([...$scope, $side.'_id'], 'movement_'.$side)->references([...$scope, 'id'])->on('locations');
                    $t->string($side.'_bucket', 16)->nullable();
                    $t->decimal($side.'_before', 18, 4)->nullable();
                    $t->decimal($side.'_after', 18, 4)->nullable();
                }
                foreach (['reverse_of' => 'stock_movements', 'count_id' => 'stock_counts', 'purchase_id' => 'purchases'] as $col => $ref) {
                    $t->unsignedBigInteger($col)->nullable();
                    $t->unique([...$product, $col], 'movement_once_'.$col);
                    $t->foreign([...$product, $col], 'movement_fk_'.$col)->references([...$product, 'id'])->on($ref);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['stock_movements', 'stock_counts', 'stock_balances', 'stock_rules', 'stock_requests'] as $table) {
            Schema::dropIfExists($table);
        }
        // InnoDB may replace the original implicit product FK index with the wider key.
        if (Schema::getConnection()->getDriverName() !== 'sqlite' && ! Schema::hasIndex('purchases', ['workspace_id', 'inventory_id', 'product_id'])) {
            Schema::table('purchases', fn (Blueprint $t) => $t->index(['workspace_id', 'inventory_id', 'product_id'], 'purchases_product_lookup'));
        }
        Schema::table('purchases', fn (Blueprint $t) => $t->dropUnique('purchase_scope_key'));
    }
};
