<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restore_receipts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('archive_id');
            $t->char('sha256', 64);
            $t->unsignedBigInteger('row_count');
            $t->unsignedBigInteger('file_count');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restore_receipts');
    }
};
