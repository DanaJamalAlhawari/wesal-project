<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('admission_id')
                ->constrained('admissions')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('care_task_id')
                ->nullable()
                ->constrained('care_tasks')
                ->restrictOnDelete();

            $table->string('vital_type', 50);

            $table->decimal('value', 10, 3);
            $table->decimal('secondary_value', 10, 3)->nullable();

            $table->string('unit', 30);

            $table->dateTime('measured_at');

            $table->boolean('requires_review')->default(false);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index([
                'admission_id',
                'vital_type',
                'measured_at'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vital_signs');
    }
};