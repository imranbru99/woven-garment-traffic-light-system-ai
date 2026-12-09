<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hourly_line_summaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->date('summary_date');
            $table->unsignedTinyInteger('hour_slot');
            $table->unsignedInteger('inline_green')->default(0);
            $table->unsignedInteger('inline_yellow')->default(0);
            $table->unsignedInteger('inline_red')->default(0);
            $table->unsignedInteger('endline_pass')->default(0);
            $table->unsignedInteger('endline_alter')->default(0);
            $table->unsignedInteger('endline_reject')->default(0);
            $table->unsignedInteger('endline_defects')->default(0);
            $table->unsignedInteger('target_qty')->default(0);
            $table->unsignedInteger('actual_qty')->default(0);
            $table->decimal('dhu', 7, 2)->default(0);
            $table->timestamps();

            $table->unique(['factory_id', 'line_id', 'summary_date', 'hour_slot'], 'hourly_summary_unique');
            $table->index(['factory_id', 'summary_date']);
        });

        Schema::create('daily_line_summaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('line_id')->constrained('lines')->cascadeOnDelete();
            $table->foreignId('style_id')->nullable()->constrained('styles')->nullOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained('buyers')->nullOnDelete();
            $table->date('summary_date');
            $table->unsignedInteger('inline_inspections_count')->default(0);
            $table->unsignedInteger('green_count')->default(0);
            $table->unsignedInteger('yellow_count')->default(0);
            $table->unsignedInteger('red_count')->default(0);
            $table->unsignedInteger('total_checked_pieces')->default(0);
            $table->unsignedInteger('total_defective_pieces')->default(0);
            $table->unsignedInteger('endline_checked')->default(0);
            $table->unsignedInteger('endline_pass')->default(0);
            $table->unsignedInteger('endline_alter')->default(0);
            $table->unsignedInteger('endline_reject')->default(0);
            $table->unsignedInteger('endline_defects')->default(0);
            $table->decimal('dhu', 7, 2)->default(0);
            $table->decimal('rft_pct', 6, 2)->default(0);
            $table->decimal('defect_rate_pct', 6, 2)->default(0);
            $table->unsignedInteger('target_qty')->default(0);
            $table->unsignedInteger('actual_qty')->default(0);
            $table->decimal('efficiency_pct', 6, 2)->default(0);
            $table->unsignedInteger('downtime_minutes')->default(0);
            $table->timestamps();

            $table->unique(['factory_id', 'line_id', 'summary_date'], 'daily_line_summary_unique');
            $table->index(['factory_id', 'summary_date']);
            $table->index(['factory_id', 'buyer_id', 'summary_date']);
            $table->index(['factory_id', 'style_id', 'summary_date']);
        });

        Schema::create('daily_operator_summaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('operators')->cascadeOnDelete();
            $table->foreignId('line_id')->nullable()->constrained('lines')->nullOnDelete();
            $table->date('summary_date');
            $table->unsignedInteger('inspections_count')->default(0);
            $table->unsignedInteger('green_count')->default(0);
            $table->unsignedInteger('yellow_count')->default(0);
            $table->unsignedInteger('red_count')->default(0);
            $table->unsignedInteger('checked_pieces')->default(0);
            $table->unsignedInteger('defective_pieces')->default(0);
            $table->decimal('defect_rate_pct', 6, 2)->default(0);
            $table->unsignedTinyInteger('risk_score')->nullable();
            $table->timestamps();

            $table->unique(['factory_id', 'operator_id', 'summary_date'], 'daily_op_summary_unique');
            $table->index(['factory_id', 'summary_date', 'red_count']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_operator_summaries');
        Schema::dropIfExists('daily_line_summaries');
        Schema::dropIfExists('hourly_line_summaries');
    }
};
