<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hospital_medication_orders', function (Blueprint $table) {
            $table->string('form_type', 30)->nullable();
            $table->string('dose_description', 500)->nullable();
            $table->string('application_site', 200)->nullable();
            $table->decimal('infusion_volume_ml', 10, 3)->nullable();
            $table->unsignedInteger('infusion_duration_minutes')->nullable();
            $table->string('strength', 30)->nullable()->change();
            $table->string('strength_unit', 20)->nullable()->change();
            $table->decimal('quantity_per_dose', 10, 3)->nullable()->change();
            $table->string('dose_unit', 30)->nullable()->change();
        });
    }
    public function down(): void
    {
        Schema::table('hospital_medication_orders', fn (Blueprint $table) => $table->dropColumn(['form_type', 'dose_description', 'application_site', 'infusion_volume_ml', 'infusion_duration_minutes']));
    }
};
