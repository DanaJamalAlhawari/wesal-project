<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('medical_record_number', 50)->unique();

            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('national_id', 30)->nullable()->unique();

            $table->date('date_of_birth');
            $table->string('gender', 20)->nullable();
            $table->string('blood_type', 5)->nullable();

            $table->string('phone', 20)->nullable();
            $table->string('address')->nullable();

            $table->text('medical_history')->nullable();
            $table->text('allergies')->nullable();

            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};