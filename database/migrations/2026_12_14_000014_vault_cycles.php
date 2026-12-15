<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vault_cycles', function (Blueprint $t) {
            $t->uuid('reference')->primary();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $scope = ['workspace_id', 'inventory_id'];
            $t->foreign($scope)->references(['workspace_id', 'id'])->on('inventories');
            $t->string('cycle', 12);
            $t->date('scheduled_on');
            $t->date('retain_until');
            $t->unique([...$scope, 'cycle', 'scheduled_on'], 'vault_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vault_cycles');
    }
};
