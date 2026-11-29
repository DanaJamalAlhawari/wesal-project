<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title', 200);
            $table->text('message');

            $table->enum('type', [
                'task',
                'appointment',
                'instruction',
                'alert',
                'reminder',
                'general'
            ]);

            $table->enum('priority', [
                'low',
                'medium',
                'high',
                'urgent'
            ])->default('medium');

            $table->foreignId('care_task_id')
                ->nullable()
                ->constrained('care_tasks')
                ->restrictOnDelete();

            $table->foreignId('appointment_id')
                ->nullable()
                ->constrained('appointments')
                ->restrictOnDelete();

            $table->foreignId('clinical_instruction_id')
                ->nullable()
                ->constrained('clinical_instructions')
                ->restrictOnDelete();

            $table->foreignId('home_care_task_id')
                ->nullable()
                ->constrained('home_care_tasks')
                ->restrictOnDelete();

            $table->foreignId('vital_sign_id')
                ->nullable()
                ->constrained('vital_signs')
                ->restrictOnDelete();

            $table->foreignId('ai_analysis_id')
                ->nullable()
                ->constrained('ai_analyses')
                ->restrictOnDelete();

            $table->foreignId('discharge_plan_id')
                ->nullable()
                ->constrained('discharge_plans')
                ->restrictOnDelete();

            $table->dateTime('read_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};