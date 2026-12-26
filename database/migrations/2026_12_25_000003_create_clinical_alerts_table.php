<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('admission_id')
                ->nullable()
                ->constrained('admissions')
                ->restrictOnDelete();

            $table->foreignId('vital_sign_id')
                ->nullable()
                ->constrained('vital_signs')
                ->restrictOnDelete();

            $table->string('alert_code', 100);
            $table->string('title', 200);
            $table->text('description')->nullable();

            $table->enum('severity', [
                'low',
                'medium',
                'high',
                'urgent',
            ]);

            $table->enum('status', [
                'open',
                'acknowledged',
                'resolved',
                'cancelled',
            ])->default('open');

            $table->dateTime('triggered_at');

            $table->foreignId('acknowledged_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('acknowledged_at')->nullable();

            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->index(
                ['patient_id', 'status', 'triggered_at'],
                'clinical_alerts_patient_status_time_index'
            );

            $table->index(
                ['admission_id', 'status', 'triggered_at'],
                'clinical_alerts_admission_status_time_index'
            );
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('clinical_alert_id')
                ->nullable()
                ->after('discharge_plan_id')
                ->constrained('clinical_alerts')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['clinical_alert_id']);
            $table->dropColumn('clinical_alert_id');
        });

        Schema::dropIfExists('clinical_alerts');
    }
};
