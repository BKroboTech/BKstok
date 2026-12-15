<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('workspace_members', function (Blueprint $t) {
            $t->foreignId('workspace_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->primary(['workspace_id', 'user_id']);
        });
        Schema::create('inventories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained();
            $t->string('name');
            $t->unique(['workspace_id', 'id']);
        });
        Schema::create('inventory_members', function (Blueprint $t) {
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->unsignedBigInteger('user_id');
            $t->enum('role', ['admin', 'operator', 'viewer']);
            $t->primary(['workspace_id', 'inventory_id', 'user_id']);
            $t->foreign(['workspace_id', 'inventory_id'])->references(['workspace_id', 'id'])->on('inventories');
            $t->foreign(['workspace_id', 'user_id'])->references(['workspace_id', 'user_id'])->on('workspace_members');
        });
    }

    public function down(): void
    {
        foreach (['inventory_members', 'inventories', 'workspace_members', 'workspaces'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
