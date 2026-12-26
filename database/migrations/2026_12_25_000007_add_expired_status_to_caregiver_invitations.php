<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('caregiver_invitations', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'accepted',
                'revoked',
                'expired',
            ])->default('pending')->change();
        });
    }

    public function down(): void
    {
        DB::table('caregiver_invitations')
            ->where('status', 'expired')
            ->update(['status' => 'revoked']);

        Schema::table('caregiver_invitations', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'accepted',
                'revoked',
            ])->default('pending')->change();
        });
    }
};
