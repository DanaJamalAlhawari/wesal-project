<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_analyses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('admission_id')
                ->nullable()
                ->constrained('admissions')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->string('analysis_type', 100);

            $table->string('model_name', 100)->nullable();
            $table->string('model_version', 50)->nullable();

            $table->json('input_summary')->nullable();
            $table->json('analysis_result')->nullable();

            $table->enum('risk_level', [
                'low',
                'medium',
                'high',
                'urgent'
            ])->nullable();

            $table->text('recommendations')->nullable();

            $table->enum('status', [
                'pending',
                'completed',
                'failed'
            ])->default('pending');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->dateTime('analyzed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_analyses');
    }
};