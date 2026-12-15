<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $scope = ['workspace_id', 'inventory_id'];
        $key = [...$scope, 'id'];
        Schema::create('products', function (Blueprint $t) use ($scope, $key) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->unsignedBigInteger('category_id');
            $t->foreign([...$scope, 'category_id'])->references($key)->on('categories');
            $t->unique($key);
            $t->unsignedBigInteger('number');
            $t->unique([...$scope, 'number']);
            $t->uuid('uuid')->unique();
            $t->string('name', 180);
            $t->enum('kind', ['asset', 'consumable']);
            $t->enum('tracking', ['quantity', 'measure', 'individual']);
            $t->string('unit', 24);
            $t->enum('status', ['draft', 'pending', 'active', 'archived']);
            $t->string('physical', 24)->nullable();
            $t->string('working', 24)->nullable();
            foreach (['brand', 'manufacturer', 'model', 'mpn', 'barcode', 'summary'] as $column) {
                $t->string($column)->nullable();
            }
            $t->text('description')->nullable();
            $t->text('notes')->nullable();
            $t->json('tags');
            $t->json('attributes');
            $t->foreignId('created_by')->constrained('users');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        foreach (['product_locations', 'product_instances', 'purchases', 'product_events'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($scope, $key, $table) {
                $t->id();
                foreach ([...$scope, 'product_id'] as $column) {
                    $t->unsignedBigInteger($column);
                }
                $product = [...$scope, 'product_id'];
                $t->foreign($product, 'fk_'.$table.'_product')->references($key)->on('products');
                if (in_array($table, ['product_instances', 'product_locations'])) {
                    $t->unsignedBigInteger('location_id');
                    $t->foreign([...$scope, 'location_id'], 'fk_'.$table.'_location')->references($key)->on('locations');
                }
                if ($table === 'product_locations') {
                    $t->unique([...$product, 'location_id'], 'product_location_unique');
                } elseif ($table === 'product_instances') {
                    $t->uuid('uuid')->unique();
                    $t->unsignedBigInteger('number');
                    $t->string('serial', 120);
                    $t->string('physical', 24);
                    $t->string('working', 24);
                    $t->unique([...$product, 'number'], 'instance_number_unique');
                    $t->unique([...$product, 'serial'], 'instance_serial_unique');
                    $t->unique([...$product, 'id'], 'instance_scope_unique');
                } elseif ($table === 'purchases') {
                    $t->date('purchased_on');
                    $t->string('supplier', 160);
                    $t->string('url', 1024)->nullable();
                    $t->decimal('quantity', 18, 4);
                    $t->decimal('unit_price', 18, 4);
                    $t->decimal('total', 36, 8);
                    $t->char('currency', 3);
                    $t->string('invoice', 100)->nullable();
                    $t->date('warranty_until')->nullable();
                    $t->foreignId('created_by')->constrained('users');
                } else {
                    $t->foreignId('actor_id')->constrained('users');
                    $t->string('action', 24);
                    $t->json('changed');
                    $t->uuid('request_id');
                    $t->string('fingerprint', 64);
                    $t->unique([...$scope, 'request_id'], 'product_retry');
                }
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        foreach (['product_events', 'purchases', 'product_instances', 'product_locations', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
