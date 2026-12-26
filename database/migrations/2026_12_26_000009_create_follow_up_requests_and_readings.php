<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_up_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 30);
            $table->string('title', 200);
            $table->text('instructions');
            $table->string('dosage', 100)->nullable();
            $table->string('frequency', 200)->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->string('location', 255)->nullable();
            $table->foreignId('vital_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('unit', 30)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['admission_id', 'status']);
        });
        Schema::create('follow_up_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('family_member_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('value', 10, 3);
            $table->decimal('secondary_value', 10, 3)->nullable();
            $table->string('unit', 30);
            $table->dateTime('measured_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_readings');
        Schema::dropIfExists('follow_up_requests');
    }
};
