<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('room_id')
                ->constrained('rooms')
                ->restrictOnDelete();

            $table->foreignId('doctor_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('admitted_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('admission_date');
            $table->dateTime('discharge_date')->nullable();

            $table->text('admission_reason')->nullable();
            $table->text('diagnosis')->nullable();

            $table->enum('status', [
                'admitted',
                'discharged',
                'cancelled'
            ])->default('admitted');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['patient_id', 'status']);
            $table->index(['room_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admissions');
    }
};