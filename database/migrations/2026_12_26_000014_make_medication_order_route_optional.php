<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hospital_medication_orders', function (Blueprint $table) {
            $table->string('administration_route', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep historical orders without a route intact.
    }
};
