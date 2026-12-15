<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_reviews', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->foreign(['workspace_id', 'inventory_id'])->references(['workspace_id', 'id'])->on('inventories');
            $t->foreignId('created_by')->constrained('users');
            $t->char('digest', 64);
            $t->json('payload');
            $t->json('accepted')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->foreign(['workspace_id', 'inventory_id', 'product_id'])->references(['workspace_id', 'inventory_id', 'id'])->on('products');
            $t->string('state', 20)->default('pending');
            $t->timestamps();
            $t->unique(['workspace_id', 'inventory_id', 'created_by', 'digest'], 'review_retry');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_reviews');
    }
};
