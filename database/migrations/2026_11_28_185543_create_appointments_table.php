<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('doctor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            $table->foreignId('admission_id')
                ->nullable()
                ->constrained('admissions')
                ->restrictOnDelete();

            $table->foreignId('discharge_plan_id')
                ->nullable()
                ->constrained('discharge_plans')
                ->restrictOnDelete();

            $table->string('appointment_type', 100);
            $table->string('title', 200);
            $table->text('description')->nullable();

            $table->dateTime('scheduled_at');
            $table->unsignedInteger('duration_minutes')->nullable();

            $table->enum('status', [
                'scheduled',
                'completed',
                'cancelled',
                'missed'
            ])->default('scheduled');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['doctor_id', 'scheduled_at']);
            $table->index(['patient_id', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};