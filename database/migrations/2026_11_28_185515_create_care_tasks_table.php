<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_tasks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('admission_id')
                ->constrained('admissions')
                ->restrictOnDelete();

            $table->foreignId('clinical_instruction_id')
                ->nullable()
                ->constrained('clinical_instructions')
                ->restrictOnDelete();

            $table->foreignId('assigned_nurse_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('completed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title', 200);
            $table->text('description')->nullable();

            $table->enum('priority', [
                'low',
                'medium',
                'high',
                'urgent'
            ])->default('medium');

            $table->enum('status', [
                'pending',
                'in_progress',
                'completed',
                'cancelled'
            ])->default('pending');

            $table->dateTime('scheduled_at');
            $table->dateTime('completed_at')->nullable();
            $table->text('completion_notes')->nullable();

            $table->timestamps();

            $table->index([
                'assigned_nurse_id',
                'status',
                'scheduled_at'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_tasks');
    }
};