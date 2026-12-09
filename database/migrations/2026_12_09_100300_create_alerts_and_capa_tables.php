<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->nullable()->constrained('lines')->cascadeOnDelete();
            $table->foreignId('workstation_id')->nullable()->constrained('workstations')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->foreignUuid('inline_inspection_id')->nullable()->constrained('inline_inspections')->nullOnDelete();
            $table->string('alert_type', 32);
            $table->string('severity', 16)->default('critical');
            $table->string('status', 24)->default('open'); // open, acknowledged, escalated, resolved
            $table->unsignedTinyInteger('escalation_level')->default(0);
            $table->timestamp('escalated_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('message');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['factory_id', 'status', 'escalation_level', 'created_at'], 'alerts_active_idx');
            $table->index(['factory_id', 'line_id', 'status']);
        });

        Schema::create('corrective_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('alert_id')->nullable()->constrained('alerts')->nullOnDelete();
            $table->foreignUuid('inline_inspection_id')->constrained('inline_inspections')->cascadeOnDelete();
            $table->foreignId('workstation_id')->constrained('workstations')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->string('root_cause_category', 32);
            $table->text('root_cause_notes');
            $table->text('action_taken');
            $table->boolean('suggested_by_ai')->default(false);
            $table->boolean('requires_retraining')->default(false);
            $table->boolean('requires_machine_check')->default(false);
            $table->string('status', 24)->default('implemented'); // pending, implemented, verified, rejected
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('verified_by_inspection_id')->nullable()->constrained('inline_inspections')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['factory_id', 'workstation_id', 'status']);
            $table->index(['factory_id', 'inline_inspection_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corrective_actions');
        Schema::dropIfExists('alerts');
    }
};
