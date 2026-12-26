<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hospital_medication_doses')) Schema::create('hospital_medication_doses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->restrictOnDelete();
            $table->foreignId('ordered_by')->constrained('users')->restrictOnDelete();
            $table->string('medication_name', 200);
            $table->string('dosage', 100);
            $table->text('instructions')->nullable();
            $table->dateTime('scheduled_at');
            $table->string('status', 20)->default('pending');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('recorded_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['admission_id', 'scheduled_at']);
        });
        if (!Schema::hasTable('hospital_meals')) Schema::create('hospital_meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->restrictOnDelete();
            $table->date('meal_date');
            $table->string('meal', 20);
            $table->string('status', 20);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('recorded_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['admission_id', 'meal_date', 'meal']);
        });
        if (!Schema::hasTable('hospital_activities')) Schema::create('hospital_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->restrictOnDelete();
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->string('type', 40);
            $table->string('message', 500);
            $table->dateTime('occurred_at');
            $table->timestamps();
        });
        if (!Schema::hasTable('family_notifications')) Schema::create('family_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_member_id')->constrained()->restrictOnDelete();
            $table->foreignId('hospital_activity_id')->constrained()->restrictOnDelete();
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
        });
        // Short explicit name also permits resuming a partially applied MySQL DDL migration.
        if (!Schema::hasIndex('family_notifications', 'family_activity_unique')) {
            Schema::table('family_notifications', fn (Blueprint $table) => $table->unique(['family_member_id', 'hospital_activity_id'], 'family_activity_unique'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('family_notifications');
        Schema::dropIfExists('hospital_activities');
        Schema::dropIfExists('hospital_meals');
        Schema::dropIfExists('hospital_medication_doses');
    }
};
