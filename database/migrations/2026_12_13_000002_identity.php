<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->text('otp_secret')->nullable();
            $t->unsignedBigInteger('otp_step')->default(0);
            $t->unsignedInteger('session_version')->default(0);
            $t->boolean('must_change')->default(false);
        });
        Schema::table('inventory_members', function (Blueprint $t) {
            $t->enum('state', ['active', 'inactive', 'locked'])->default('active');
            $t->unsignedBigInteger('valid_after')->default(0);
            $t->timestamp('last_login')->nullable();
            $t->json('abilities')->nullable();
        });
        Schema::create('membership_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('inventory_id');
            $t->foreignId('actor_id')->constrained('users');
            $t->foreignId('subject_id')->constrained('users');
            $t->string('action', 40);
            $t->json('changes')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->foreign(['workspace_id', 'inventory_id'])->references(['workspace_id', 'id'])->on('inventories');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_events');
        Schema::table('inventory_members', fn (Blueprint $t) => $t->dropColumn(['state', 'valid_after', 'last_login', 'abilities']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['otp_secret', 'otp_step', 'session_version', 'must_change']));
    }
};
