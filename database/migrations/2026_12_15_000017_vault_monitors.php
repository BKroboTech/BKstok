<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vault_monitors', function (Blueprint $t) {
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $scope = ['workspace_id', 'inventory_id'];
            $t->primary($scope);
            $t->foreign($scope)->references(['workspace_id', 'id'])->on('inventories');
            $t->boolean('paused');
            $t->unsignedBigInteger('since');
            $t->unsignedInteger('warning_mib')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vault_monitors');
    }
};
