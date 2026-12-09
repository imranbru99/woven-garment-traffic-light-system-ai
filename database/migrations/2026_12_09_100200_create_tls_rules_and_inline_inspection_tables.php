<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tls_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained('buyers')->cascadeOnDelete();
            $table->foreignId('style_id')->nullable()->constrained('styles')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('sample_size')->default(7);
            $table->unsignedSmallInteger('yellow_min_defective')->default(1);
            $table->unsignedSmallInteger('red_min_defective')->default(2);
            $table->boolean('critical_defect_triggers_red')->default(true);
            $table->unsignedTinyInteger('required_rounds_per_day')->default(4);
            $table->unsignedSmallInteger('green_recheck_minutes')->default(120);
            $table->unsignedSmallInteger('yellow_recheck_minutes')->default(45);
            $table->unsignedSmallInteger('red_recheck_minutes')->default(20);
            $table->unsignedTinyInteger('repeated_red_threshold')->default(2);
            $table->unsignedSmallInteger('repeated_red_window_hours')->default(24);
            $table->unsignedSmallInteger('escalation_l1_minutes')->default(15);
            $table->unsignedSmallInteger('escalation_l2_minutes')->default(30);
            $table->boolean('require_capa_before_red_release')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['factory_id', 'style_id', 'buyer_id', 'is_active'], 'tls_rules_lookup_idx');
        });

        Schema::create('inline_inspections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('workstation_id')->constrained('workstations')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('operators')->cascadeOnDelete();
            $table->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('style_id')->nullable()->constrained('styles')->nullOnDelete();
            $table->foreignId('operation_bulletin_id')->nullable()->constrained('operation_bulletins')->nullOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('tls_rule_id')->nullable()->constrained('tls_rules')->nullOnDelete();
            $table->string('inspection_type', 24)->default('routine'); // routine, reinspection
            $table->unsignedTinyInteger('round_number')->default(1);
            $table->unsignedSmallInteger('sample_size')->default(7);
            $table->unsignedSmallInteger('checked_pieces')->default(7);
            $table->unsignedSmallInteger('defective_pieces')->default(0);
            $table->boolean('has_critical_defect')->default(false);
            $table->string('previous_status', 16)->default('idle');
            $table->string('computed_status', 16); // green, yellow, red
            $table->timestamp('next_due_at')->nullable();
            $table->string('bundle_no', 64)->nullable();
            $table->json('held_bundles')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('client_created_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->string('device_id', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'line_id', 'created_at'], 'inline_factory_line_created_idx');
            $table->index(['factory_id', 'workstation_id', 'created_at'], 'inline_factory_ws_created_idx');
            $table->index(['factory_id', 'operator_id', 'computed_status', 'created_at'], 'inline_factory_op_status_idx');
            $table->index(['factory_id', 'style_id', 'created_at'], 'inline_factory_style_created_idx');
        });

        Schema::create('inline_inspection_defects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignUuid('inline_inspection_id')->constrained('inline_inspections')->cascadeOnDelete();
            $table->foreignId('defect_type_id')->constrained('defect_types')->restrictOnDelete();
            $table->unsignedSmallInteger('count')->default(1);
            $table->string('severity_snapshot', 16);
            $table->string('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'defect_type_id', 'created_at'], 'inline_def_factory_type_idx');
            $table->index(['inline_inspection_id']);
        });

        Schema::create('inspection_photos', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('inspectable_type', 120);
            $table->string('inspectable_id', 64);
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 64)->nullable();
            $table->unsignedInteger('size_bytes')->default(0);
            $table->foreignId('ai_suggested_defect_type_id')->nullable()->constrained('defect_types')->nullOnDelete();
            $table->boolean('ai_suggestion_confirmed')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'inspectable_type', 'inspectable_id'], 'photos_morph_idx');
        });

        Schema::create('inspection_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('auditable_type', 120);
            $table->string('auditable_id', 64);
            $table->string('action', 48); // correction_note, override_blocked, bundle_release, etc.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'auditable_type', 'auditable_id'], 'audit_morph_idx');
        });

        Schema::create('bundle_holds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignUuid('inline_inspection_id')->constrained('inline_inspections')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('workstation_id')->constrained('workstations')->cascadeOnDelete();
            $table->json('bundle_numbers');
            $table->unsignedInteger('quantity_held')->default(0);
            $table->string('status', 24)->default('held'); // held, reworked, released
            $table->foreignUuid('released_by_inspection_id')->nullable()->constrained('inline_inspections')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['factory_id', 'workstation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bundle_holds');
        Schema::dropIfExists('inspection_audit_logs');
        Schema::dropIfExists('inspection_photos');
        Schema::dropIfExists('inline_inspection_defects');
        Schema::dropIfExists('inline_inspections');
        Schema::dropIfExists('tls_rules');
    }
};
