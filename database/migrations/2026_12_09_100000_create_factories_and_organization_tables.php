<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factories', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('timezone', 64)->default('Asia/Dhaka');
            $table->string('default_locale', 10)->default('en');
            $table->text('address')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('factory_id')->nullable()->after('id')->constrained('factories')->nullOnDelete();
            $table->string('phone', 32)->nullable()->after('email');
            $table->string('locale', 10)->default('en')->after('phone');
            $table->boolean('is_active')->default(true)->after('locale');

            $table->index(['factory_id', 'is_active']);
        });

        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['factory_id', 'code']);
            $table->index(['factory_id', 'is_active']);
        });

        Schema::create('floors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->smallInteger('floor_number')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['factory_id', 'code']);
            $table->index(['factory_id', 'unit_id']);
        });

        Schema::create('lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('floor_id')->constrained('floors')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->foreignId('line_chief_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('layout_columns')->default(6);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['factory_id', 'code']);
            $table->index(['factory_id', 'floor_id', 'is_active']);
        });

        Schema::create('user_scopes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->cascadeOnDelete();
            $table->foreignId('floor_id')->nullable()->constrained('floors')->cascadeOnDelete();
            $table->foreignId('line_id')->nullable()->constrained('lines')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'factory_id']);
            $table->index(['factory_id', 'floor_id', 'line_id']);
        });

        Schema::create('shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('name', 64);
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('break_minutes')->default(60);
            $table->decimal('working_hours', 4, 2)->default(8.00);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['factory_id', 'is_default']);
        });

        Schema::create('holidays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('name');
            $table->string('type', 32)->default('public');
            $table->timestamps();

            $table->unique(['factory_id', 'holiday_date']);
        });

        Schema::create('factory_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('key', 120);
            $table->json('value')->nullable();
            $table->timestamps();

            $table->unique(['factory_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_settings');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('user_scopes');
        Schema::dropIfExists('lines');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('units');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('factory_id');
            $table->dropColumn(['phone', 'locale', 'is_active']);
        });

        Schema::dropIfExists('factories');
    }
};
