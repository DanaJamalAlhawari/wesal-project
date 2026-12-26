<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vital_signs', function (Blueprint $table) {
            $table->string('nursing_round', 10)->nullable();
            $table->string('nursing_shift_code', 1)->nullable();
            $table->date('nursing_shift_date')->nullable();
            $table->index(['admission_id', 'nursing_shift_date', 'nursing_shift_code'], 'vital_nursing_rounds_index');
        });
    }

    public function down(): void
    {
        Schema::table('vital_signs', function (Blueprint $table) {
            $table->dropIndex('vital_nursing_rounds_index');
            $table->dropColumn(['nursing_round', 'nursing_shift_code', 'nursing_shift_date']);
        });
    }
};
