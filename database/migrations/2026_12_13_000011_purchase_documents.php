<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LINK = ['workspace_id', 'inventory_id', 'subject_id', 'purchase_id'];

    public function up(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->foreign(self::LINK, 'media_purchase_scope')
                ->references(['workspace_id', 'inventory_id', 'product_id', 'id'])->on('purchases');
        });
    }

    public function down(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            $table->dropForeign(Schema::getConnection()->getDriverName() === 'sqlite' ? self::LINK : 'media_purchase_scope');
            $table->dropColumn('purchase_id');
        });
    }
};
