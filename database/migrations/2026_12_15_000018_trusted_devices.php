<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trusted_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['id', 'user_id']);
            $t->char('digest', 64)->unique();
            $t->string('label', 64);
            $t->unsignedBigInteger('version');
            $t->unsignedBigInteger('signed_at');
            $t->timestamp('last_used');
        });
        Schema::create('device_grants', function (Blueprint $t) {
            $t->unsignedBigInteger('device_id');
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->unsignedBigInteger('user_id');
            $scope = ['workspace_id', 'inventory_id', 'user_id'];
            $t->primary(['device_id', ...$scope]);
            $t->foreign(['device_id', 'user_id'], 'dg_owner')->references(['id', 'user_id'])->on('trusted_devices')->cascadeOnDelete();
            $t->foreign($scope, 'dg_member')->references($scope)->on('inventory_members')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_grants');
        Schema::dropIfExists('trusted_devices');
    }
};
