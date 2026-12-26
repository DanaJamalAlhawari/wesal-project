<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep every account and patient link; only normalize the role value.
        DB::table('users')
            ->where('role', 'family')
            ->update(['role' => 'caregiver']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'admin',
                'doctor',
                'nurse',
                'patient',
                'caregiver',
            ])->change();
        });
    }

    public function down(): void
    {
        // Restore the previous allowed value without changing caregiver accounts.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'admin',
                'doctor',
                'nurse',
                'patient',
                'family',
                'caregiver',
            ])->change();
        });
    }
};
