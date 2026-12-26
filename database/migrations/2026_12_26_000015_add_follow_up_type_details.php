<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('follow_up_requests', function (Blueprint $table) {
            $table->string('medication_duration', 200)->nullable();
            $table->string('body_site', 200)->nullable();
            $table->text('preparation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_requests', function (Blueprint $table) {
            $table->dropColumn(['medication_duration', 'body_site', 'preparation']);
        });
    }
};
