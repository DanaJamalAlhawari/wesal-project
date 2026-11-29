<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_caregivers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('caregiver_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('authorized_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('relationship', 50);

            $table->enum('access_level', [
                'basic',
                'limited',
                'full'
            ])->default('basic');

            $table->dateTime('valid_from')->nullable();
            $table->dateTime('valid_until')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['patient_id', 'caregiver_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_caregivers');
    }
};