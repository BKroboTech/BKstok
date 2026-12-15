<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->foreign(['workspace_id', 'inventory_id'])->references(['workspace_id', 'id'])->on('inventories');
            $t->string('subject', 12);
            $t->unsignedBigInteger('subject_id');
            $t->foreignId('created_by')->constrained('users');
            $t->uuid('series');
            $t->unsignedInteger('revision');
            $t->boolean('featured')->default(false);
            $t->string('name');
            $t->string('mime', 64);
            $t->unsignedInteger('bytes');
            $t->string('kind', 40);
            $t->string('source', 1000)->nullable();
            $t->string('description', 500)->nullable();
            $t->char('sha256', 64);
            $t->json('settings');
            $t->timestamp('created_at');
            $scope = ['workspace_id', 'inventory_id', 'subject', 'subject_id'];
            $t->unique([...$scope, 'series', 'revision'], 'media_revision');
            $t->index([...$scope, 'sha256'], 'media_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
