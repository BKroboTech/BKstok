<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_audit', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->foreign(['workspace_id', 'inventory_id'])->references(['workspace_id', 'id'])->on('inventories');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('action', 32);
            $t->boolean('success');
            $t->uuid('reference')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['workspace_id', 'inventory_id', 'id'], 'audit_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_audit');
    }
};
