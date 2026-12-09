<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('endline_inspections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('style_id')->constrained('styles')->cascadeOnDelete();
            $table->foreignId('order_color_id')->nullable()->constrained('order_colors')->nullOnDelete();
            $table->foreignId('order_size_id')->nullable()->constrained('order_sizes')->nullOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->string('garment_barcode', 64)->nullable();
            $table->string('result', 16); // pass, alter, reject
            $table->boolean('is_recheck')->default(false);
            $table->unsignedSmallInteger('defect_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('inspected_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'line_id', 'inspected_at'], 'endline_factory_line_idx');
            $table->index(['factory_id', 'order_id', 'result'], 'endline_factory_order_idx');
            $table->index(['factory_id', 'style_id', 'inspected_at'], 'endline_factory_style_idx');
        });

        Schema::create('endline_inspection_defects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignUuid('endline_inspection_id')->constrained('endline_inspections')->cascadeOnDelete();
            $table->foreignId('defect_type_id')->constrained('defect_types')->restrictOnDelete();
            $table->foreignId('operation_bulletin_id')->nullable()->constrained('operation_bulletins')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->unsignedSmallInteger('count')->default(1);
            $table->string('severity_snapshot', 16);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'defect_type_id', 'created_at'], 'endline_def_factory_type_idx');
        });

        Schema::create('hourly_production_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('style_id')->nullable()->constrained('styles')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->date('production_date');
            $table->unsignedTinyInteger('hour_slot'); // 1..14 (working hour of shift)
            $table->unsignedInteger('target_qty')->default(0);
            $table->unsignedInteger('actual_qty')->default(0);
            $table->unsignedInteger('pass_qty')->default(0);
            $table->unsignedInteger('alter_qty')->default(0);
            $table->unsignedInteger('reject_qty')->default(0);
            $table->unsignedSmallInteger('present_operators')->default(0);
            $table->unsignedSmallInteger('working_minutes')->default(60);
            $table->decimal('smv_earned', 10, 2)->default(0);
            $table->decimal('efficiency_pct', 6, 2)->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['factory_id', 'line_id', 'production_date', 'hour_slot'], 'hourly_prod_unique');
            $table->index(['factory_id', 'production_date']);
        });

        Schema::create('line_stoppages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->string('reason_category', 32);
            $table->text('reason_details')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedSmallInteger('affected_operators')->default(1);
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['factory_id', 'line_id', 'started_at']);
        });

        Schema::create('maintenance_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('workstation_id')->constrained('workstations')->cascadeOnDelete();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->foreignUuid('inline_inspection_id')->nullable()->constrained('inline_inspections')->nullOnDelete();
            $table->foreignId('alert_id')->nullable()->constrained('alerts')->nullOnDelete();
            $table->string('ticket_no', 32)->unique();
            $table->string('priority', 16)->default('high');
            $table->string('issue_summary');
            $table->text('issue_details')->nullable();
            $table->string('status', 24)->default('open'); // open, assigned, in_progress, resolved, closed
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reported_at')->useCurrent();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedInteger('response_time_minutes')->nullable();
            $table->unsignedInteger('repair_time_minutes')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->string('parts_used')->nullable();
            $table->timestamps();

            $table->index(['factory_id', 'status', 'priority']);
            $table->index(['factory_id', 'machine_id', 'reported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_tickets');
        Schema::dropIfExists('line_stoppages');
        Schema::dropIfExists('hourly_production_logs');
        Schema::dropIfExists('endline_inspection_defects');
        Schema::dropIfExists('endline_inspections');
    }
};
