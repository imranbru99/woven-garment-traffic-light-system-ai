<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_call_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider', 32); // openai, gemini, null
            $table->string('model', 80)->nullable();
            $table->string('feature', 40);
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 10, 6)->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('status', 32)->default('success'); // success, failed, budget_exceeded, insufficient_data
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'created_at']);
            $table->index(['factory_id', 'feature', 'status']);
        });

        Schema::create('ai_daily_summaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->nullable()->constrained('lines')->cascadeOnDelete();
            $table->date('summary_date');
            $table->string('locale', 10)->default('en');
            $table->longText('content');
            $table->json('metrics_snapshot')->nullable();
            $table->foreignId('ai_call_log_id')->nullable()->constrained('ai_call_logs')->nullOnDelete();
            $table->timestamps();

            $table->unique(['factory_id', 'line_id', 'summary_date', 'locale'], 'ai_summary_unique');
        });

        Schema::create('ai_risk_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('target_type', 24); // operator, operation
            $table->unsignedBigInteger('target_id');
            $table->foreignId('line_id')->nullable()->constrained('lines')->nullOnDelete();
            $table->date('assessment_date');
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->string('risk_level', 24)->default('insufficient_data'); // low, medium, high, insufficient_data
            $table->json('reasons')->nullable();
            $table->foreignId('ai_call_log_id')->nullable()->constrained('ai_call_logs')->nullOnDelete();
            $table->timestamps();

            $table->index(['factory_id', 'assessment_date', 'target_type'], 'ai_risk_lookup_idx');
            $table->index(['factory_id', 'target_type', 'target_id']);
        });

        Schema::create('ai_qa_conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('question');
            $table->json('tool_calls_used')->nullable();
            $table->longText('answer');
            $table->string('locale', 10)->default('en');
            $table->foreignId('ai_call_log_id')->nullable()->constrained('ai_call_logs')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'user_id', 'created_at']);
        });

        // Reserved future API ingestion table for real-time camera defect detection
        Schema::create('vision_inference_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('workstation_id')->nullable()->constrained('workstations')->nullOnDelete();
            $table->string('camera_device_id', 80);
            $table->json('payload');
            $table->string('status', 24)->default('received');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'workstation_id', 'created_at'], 'vision_events_idx');
        });

        Schema::create('hardware_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('workstation_id')->nullable()->constrained('workstations')->nullOnDelete();
            $table->string('device_uid', 64)->unique();
            $table->string('name');
            $table->string('firmware_version', 32)->nullable();
            $table->string('transport', 16)->default('http'); // http, mqtt
            $table->string('api_token_hash', 128);
            $table->string('current_light_color', 16)->default('off');
            $table->boolean('buzzer_active')->default(false);
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->boolean('is_online')->default(false);
            $table->timestamp('offline_alerted_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['factory_id', 'workstation_id']);
            $table->index(['factory_id', 'is_online', 'last_heartbeat_at']);
        });

        Schema::create('hardware_device_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('hardware_device_id')->constrained('hardware_devices')->cascadeOnDelete();
            $table->string('event_type', 32); // heartbeat, color_push, ack, offline, reconnect
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['factory_id', 'hardware_device_id', 'created_at'], 'hw_logs_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hardware_device_logs');
        Schema::dropIfExists('hardware_devices');
        Schema::dropIfExists('vision_inference_events');
        Schema::dropIfExists('ai_qa_conversations');
        Schema::dropIfExists('ai_risk_assessments');
        Schema::dropIfExists('ai_daily_summaries');
        Schema::dropIfExists('ai_call_logs');
    }
};
