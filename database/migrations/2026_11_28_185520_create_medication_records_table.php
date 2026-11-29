<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('admission_id')
                ->constrained('admissions')
                ->restrictOnDelete();

            $table->foreignId('care_task_id')
                ->nullable()
                ->constrained('care_tasks')
                ->restrictOnDelete();

            $table->foreignId('clinical_instruction_id')
                ->constrained('clinical_instructions')
                ->restrictOnDelete();

            $table->foreignId('administered_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('medication_name', 200);
            $table->decimal('dosage', 10, 3);
            $table->string('dosage_unit', 30);
            $table->string('administration_route', 50)->nullable();

            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('administered_at');

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_records');
    }
};