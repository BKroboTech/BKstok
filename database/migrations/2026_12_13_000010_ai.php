<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['ai_profiles', 'ai_runs'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $scope = ['workspace_id', 'inventory_id'];
                $t->id();
                $t->unsignedBigInteger('workspace_id');
                $t->unsignedBigInteger('inventory_id');
                $t->foreign($scope)->references(['workspace_id', 'id'])->on('inventories');
                $t->string('task', 24);
                $t->string('provider', 20);
                $t->string('model', 100);
                $t->unsignedInteger('estimate');
                $t->timestamps();
                if ($name === 'ai_profiles') {
                    $t->unique([...$scope, 'task'], 'ai_task');
                    $t->uuid('revision');
                    $t->boolean('enabled');
                    $t->text('credential')->nullable();
                    $t->unsignedInteger('daily');
                    $t->unsignedInteger('monthly');
                    $t->unsignedInteger('budget');
                } else {
                    $t->foreignId('user_id')->constrained('users');
                    $t->uuid('request_id');
                    $t->char('fingerprint', 64);
                    $t->unique([...$scope, 'user_id', 'request_id'], 'ai_retry');
                    $t->date('day');
                    $t->index([...$scope, 'day', 'task'], 'ai_usage');
                    $t->string('state', 20);
                    $t->uuid('review_id')->nullable();
                    $t->unsignedBigInteger('input_tokens')->nullable();
                    $t->unsignedBigInteger('output_tokens')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('ai_profiles');
    }
};
