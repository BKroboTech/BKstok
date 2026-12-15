<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['locations', 'categories'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->unsignedBigInteger('workspace_id');
                $t->unsignedBigInteger('inventory_id');
                $t->unsignedBigInteger('parent_id')->nullable();
                $t->string('name', 120);
                $t->unsignedInteger('position')->default(0);
                $t->boolean('archived')->default(false);
                $t->softDeletes();
                $scope = ['workspace_id', 'inventory_id'];
                $key = [...$scope, 'id'];
                $t->unique($key);
                $t->foreign($scope)->references(['workspace_id', 'id'])->on('inventories');
                $t->foreign([...$scope, 'parent_id'])->references($key)->on($table);
                if ($table === 'locations') {
                    $t->string('kind', 40);
                    $t->string('physical_code', 64)->nullable();
                    $t->unsignedBigInteger('box_number')->nullable();
                    $t->unique([...$scope, 'box_number']);
                    $t->unique([...$scope, 'physical_code']);
                } else {
                    $t->string('icon', 24);
                    $t->string('color', 7);
                    $t->json('fields');
                    $t->json('tags');
                    $t->unsignedBigInteger('merged_into')->nullable();
                    $t->foreign([...$scope, 'merged_into'])->references($key)->on($table);
                }
            });
            Schema::create($table.'_access', function (Blueprint $t) use ($table) {
                $scope = ['workspace_id', 'inventory_id'];
                foreach ([...$scope, 'user_id', 'node_id'] as $column) {
                    $t->unsignedBigInteger($column);
                }
                $t->primary([...$scope, 'user_id', 'node_id']);
                $t->foreign([...$scope, 'user_id'], $table.'_member_fk')->references([...$scope, 'user_id'])->on('inventory_members')->cascadeOnDelete();
                $t->foreign([...$scope, 'node_id'], $table.'_node_fk')->references([...$scope, 'id'])->on($table);
            });
        }
        Schema::create('structure_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('resource', 12);
            $t->string('action', 16);
            $t->unsignedBigInteger('node_id');
            $t->unsignedBigInteger('old_parent')->nullable();
            $t->unsignedBigInteger('new_parent')->nullable();
            $t->uuid('request_id');
            $t->string('fingerprint', 64);
            $t->timestamp('created_at')->useCurrent();
            $t->foreign(['workspace_id', 'inventory_id'])->references(['workspace_id', 'id'])->on('inventories');
            $t->unique(['workspace_id', 'inventory_id', 'request_id'], 'structure_retry');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('structure_events');
        foreach (['categories', 'locations'] as $table) {
            Schema::dropIfExists($table.'_access');
            Schema::dropIfExists($table);
        }
    }
};
