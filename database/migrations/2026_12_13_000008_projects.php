<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $scope = ['workspace_id', 'inventory_id'];
        $product = [...$scope, 'product_id'];
        foreach (['projects', 'stock_assignments', 'assignment_events', 'service_records'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($scope, $product, $table) {
                $t->id();
                foreach ($scope as $k) {
                    $t->unsignedBigInteger($k);
                }
                if ($table === 'projects') {
                    $t->foreign($scope)->references(['workspace_id', 'id'])->on('inventories');
                    $t->unique([...$scope, 'id'], 'project_scope');
                    $t->unsignedBigInteger('number');
                    $t->unique([...$scope, 'number'], 'project_number');
                    $t->string('name', 150);
                } else {
                    $t->unsignedBigInteger('product_id');
                    $t->foreign($product, $table.'_product')->references([...$scope, 'id'])->on('products');
                    if ($table === 'assignment_events') {
                        $t->unsignedBigInteger('assignment_id');
                        $t->unsignedBigInteger('movement_id')->unique();
                        $t->foreign([...$product, 'assignment_id'], 'event_assignment')->references([...$product, 'id'])->on('stock_assignments');
                        $t->foreign([...$product, 'movement_id'], 'event_movement')->references([...$product, 'id'])->on('stock_movements');

                        return;
                    }
                    $t->unsignedBigInteger('device_id')->nullable();
                    $t->foreign([...$product, 'device_id'], $table.'_device')->references([...$product, 'id'])->on('product_instances');
                    $t->string('kind', 20);
                    $t->string('reason');
                    $t->date('due_on')->nullable();
                    if ($table === 'stock_assignments') {
                        $t->unique([...$product, 'id'], 'assignment_scope');
                        $t->unsignedBigInteger('number');
                        $t->unique([...$scope, 'kind', 'number'], 'assignment_number');
                        $t->unsignedBigInteger('location_id');
                        $t->foreign([...$scope, 'location_id'], 'assignment_location')->references([...$scope, 'id'])->on('locations');
                        $t->unsignedBigInteger('project_id')->nullable();
                        $t->foreign([...$scope, 'project_id'], 'assignment_project')->references([...$scope, 'id'])->on('projects');
                        $t->string('borrower', 150)->nullable();
                        $t->uuid('photo_id')->nullable();
                        $t->decimal('quantity', 18, 4)->unsigned();
                        $t->decimal('remaining', 18, 4)->unsigned();
                        $t->boolean('voided')->default(false);
                    } else {
                        $t->date('performed_on');
                        $t->string('document', 120)->nullable();
                    }
                }
                $t->uuid('request_id');
                $t->foreign([...$scope, 'request_id'], $table.'_request')->references([...$scope, 'request_id'])->on('stock_requests');
                $t->foreignId('actor_id')->constrained('users');
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        foreach (['service_records', 'assignment_events', 'stock_assignments', 'projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
