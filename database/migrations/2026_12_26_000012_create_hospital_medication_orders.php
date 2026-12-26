<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospital_medication_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->string('medication_name', 200);
            $table->string('strength', 30);
            $table->string('strength_unit', 20);
            $table->decimal('quantity_per_dose', 10, 3);
            $table->string('dose_unit', 30);
            $table->string('administration_route', 50);
            $table->unsignedTinyInteger('times_per_day');
            $table->json('daily_times');
            $table->date('starts_on'); $table->date('ends_on');
            $table->string('timezone', 100);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
        Schema::table('hospital_medication_doses', function (Blueprint $table) {
            $table->foreignId('hospital_medication_order_id')->nullable()->constrained('hospital_medication_orders')->restrictOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('hospital_medication_doses', function (Blueprint $table) { $table->dropConstrainedForeignId('hospital_medication_order_id'); });
        Schema::dropIfExists('hospital_medication_orders');
    }
};
