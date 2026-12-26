<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_caregivers', function (Blueprint $table) {
            $table->boolean('can_invite_members')
                ->default(false)
                ->after('is_active');
        });

        $firstEligibleLinks = DB::table('patient_caregivers as links')
            ->join('users', 'users.id', '=', 'links.caregiver_id')
            ->where('links.is_active', true)
            ->where('users.role', 'caregiver')
            ->where('users.status', 'active')
            ->whereNull('users.deleted_at')
            ->where(function ($query) {
                $query->whereNull('links.valid_from')
                    ->orWhere('links.valid_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('links.valid_until')
                    ->orWhere('links.valid_until', '>=', now());
            })
            ->selectRaw('MIN(links.id)')
            ->groupBy('links.patient_id');

        DB::table('patient_caregivers')
            ->whereIn('id', $firstEligibleLinks)
            ->update(['can_invite_members' => true]);

        Schema::create('caregiver_invitations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('invited_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('patient_caregiver_id')
                ->nullable()
                ->constrained('patient_caregivers')
                ->restrictOnDelete();

            $table->string('invited_email')->index();
            $table->string('relationship', 50);

            $table->enum('access_level', [
                'basic',
                'limited',
                'full',
            ])->default('limited');

            $table->string('token_hash', 64)->unique();

            $table->enum('status', [
                'pending',
                'accepted',
                'revoked',
            ])->default('pending');

            $table->dateTime('expires_at');
            $table->dateTime('accepted_at')->nullable();

            $table->foreignId('accepted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'status', 'expires_at']);
            $table->index(['invited_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caregiver_invitations');

        Schema::table('patient_caregivers', function (Blueprint $table) {
            $table->dropColumn('can_invite_members');
        });
    }
};
