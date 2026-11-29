<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_care_tasks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('care_group_id')
                ->constrained('care_groups')
                ->restrictOnDelete();

            $table->foreignId('assigned_member_id')->nullable();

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

            $table->foreign([
                'care_group_id',
                'assigned_member_id'
            ])
                ->references(['care_group_id', 'id'])
                ->on('care_group_members')
                ->restrictOnDelete();

            $table->index([
                'care_group_id',
                'status',
                'scheduled_at'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_care_tasks');
    }
};