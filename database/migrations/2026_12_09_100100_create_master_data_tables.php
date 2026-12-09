<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('machine_code', 48);
            $table->string('qr_token', 64)->unique();
            $table->string('machine_type', 64); // SNLS, Overlock, Flatlock, Bartack, Buttonhole, Feed-of-arm
            $table->string('brand', 64)->nullable();
            $table->string('model', 64)->nullable();
            $table->string('serial_no', 80)->nullable();
            $table->string('status', 32)->default('active'); // active, under_maintenance, retired
            $table->timestamp('last_serviced_at')->nullable();
            $table->timestamps();

            $table->unique(['factory_id', 'machine_code']);
            $table->index(['factory_id', 'status']);
        });

        Schema::create('operators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('employee_code', 48);
            $table->string('qr_token', 64)->unique();
            $table->string('name');
            $table->string('grade', 24)->nullable(); // A+, A, B, C, Trainee
            $table->json('skill_matrix')->nullable();
            $table->date('joined_at')->nullable();
            $table->foreignId('default_line_id')->nullable()->constrained('lines')->nullOnDelete();
            $table->string('status', 32)->default('active'); // active, on_leave, inactive
            $table->boolean('retraining_recommended')->default(false);
            $table->timestamps();

            $table->unique(['factory_id', 'employee_code']);
            $table->index(['factory_id', 'default_line_id', 'status']);
        });

        Schema::create('buyers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('country', 64)->nullable();
            $table->string('aql_standard', 32)->default('AQL 2.5');
            $table->json('contact_info')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['factory_id', 'code']);
        });

        Schema::create('styles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('buyers')->cascadeOnDelete();
            $table->string('style_no', 64);
            $table->string('name');
            $table->string('garment_type', 32)->default('shirt');
            $table->decimal('smv', 6, 2)->default(18.00);
            $table->string('season', 32)->nullable();
            $table->string('sketch_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['factory_id', 'style_no']);
            $table->index(['factory_id', 'buyer_id']);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('buyers')->cascadeOnDelete();
            $table->foreignId('style_id')->constrained('styles')->cascadeOnDelete();
            $table->string('po_number', 64);
            $table->unsignedInteger('total_qty')->default(0);
            $table->date('shipment_date')->nullable();
            $table->string('status', 32)->default('running'); // planned, running, completed, cancelled
            $table->timestamps();

            $table->unique(['factory_id', 'po_number']);
            $table->index(['factory_id', 'status']);
        });

        Schema::create('order_colors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('name', 64);
            $table->string('code', 32)->nullable();
            $table->string('hex_code', 16)->nullable();
            $table->timestamps();

            $table->index(['factory_id', 'order_id']);
        });

        Schema::create('order_sizes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('name', 24);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['factory_id', 'order_id']);
        });

        Schema::create('order_quantities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_color_id')->constrained('order_colors')->cascadeOnDelete();
            $table->foreignId('order_size_id')->constrained('order_sizes')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['order_id', 'order_color_id', 'order_size_id'], 'order_color_size_unique');
        });

        Schema::create('operation_bulletins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('style_id')->constrained('styles')->cascadeOnDelete();
            $table->string('operation_code', 32);
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->unsignedSmallInteger('sequence_no')->default(1);
            $table->string('machine_type', 64)->nullable();
            $table->decimal('smv', 5, 2)->default(0.50);
            $table->boolean('is_critical_operation')->default(false);
            $table->timestamps();

            $table->unique(['style_id', 'operation_code']);
            $table->index(['factory_id', 'style_id', 'sequence_no']);
        });

        Schema::create('workstations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete();
            $table->foreignId('current_operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->foreignId('current_operation_id')->nullable()->constrained('operation_bulletins')->nullOnDelete();
            $table->string('code', 32);
            $table->unsignedSmallInteger('sequence_no')->default(1);
            $table->unsignedSmallInteger('grid_row')->default(1);
            $table->unsignedSmallInteger('grid_col')->default(1);
            $table->string('current_status', 16)->default('idle'); // green, yellow, red, idle
            $table->timestamp('last_inspected_at')->nullable();
            $table->timestamp('next_due_at')->nullable();
            $table->unsignedSmallInteger('consecutive_reds')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['factory_id', 'line_id', 'code']);
            $table->index(['factory_id', 'line_id', 'sequence_no']);
            $table->index(['factory_id', 'current_status']);
            $table->index(['factory_id', 'next_due_at']);
        });

        Schema::create('line_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('style_id')->constrained('styles')->cascadeOnDelete();
            $table->date('assigned_date');
            $table->unsignedInteger('target_per_hour')->default(100);
            $table->unsignedSmallInteger('operators_count')->default(30);
            $table->decimal('working_hours', 4, 2)->default(8.00);
            $table->string('status', 24)->default('active'); // active, completed
            $table->timestamps();

            $table->index(['factory_id', 'line_id', 'status']);
        });

        Schema::create('defect_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('code', 24);
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('category', 32)->default('stitching');
            $table->string('severity', 16)->default('major'); // minor, major, critical
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['factory_id', 'code']);
            $table->index(['factory_id', 'severity', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('defect_types');
        Schema::dropIfExists('line_assignments');
        Schema::dropIfExists('workstations');
        Schema::dropIfExists('operation_bulletins');
        Schema::dropIfExists('order_quantities');
        Schema::dropIfExists('order_sizes');
        Schema::dropIfExists('order_colors');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('styles');
        Schema::dropIfExists('buyers');
        Schema::dropIfExists('operators');
        Schema::dropIfExists('machines');
    }
};
