<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $roles = [
        'admin',
        'doctor',
        'nurse',
        'patient',
        'family',
        'caregiver',
    ];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', $this->roles)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'caregiver')->exists()) {
            throw new \RuntimeException(
                'Cannot remove the caregiver role while caregiver accounts exist.'
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'admin',
                'doctor',
                'nurse',
                'patient',
                'family',
            ])->change();
        });
    }
};
