<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discharge_plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('admission_id')
                ->unique()
                ->constrained('admissions')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('discharge_instructions')->nullable();
            $table->text('home_care_instructions')->nullable();
            $table->text('follow_up_notes')->nullable();

            $table->enum('status', [
                'draft',
                'pending_approval',
                'approved',
                'cancelled'
            ])->default('draft');

            $table->dateTime('approved_at')->nullable();
            $table->dateTime('planned_discharge_date')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discharge_plans');
    }
};