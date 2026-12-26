<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $types = [
        'blood_pressure' => [
            'label_en' => 'Blood Pressure',
            'label_ar' => 'ضغط الدم',
            'default_unit' => 'mmHg',
            'supports_secondary_value' => true,
            'is_primary' => true,
        ],
        'blood_glucose' => [
            'label_en' => 'Blood Glucose',
            'label_ar' => 'سكر الدم',
            'default_unit' => null,
            'supports_secondary_value' => false,
            'is_primary' => true,
        ],
        'temperature' => [
            'label_en' => 'Temperature',
            'label_ar' => 'درجة الحرارة',
            'default_unit' => null,
            'supports_secondary_value' => false,
            'is_primary' => true,
        ],
        'oxygen_saturation' => [
            'label_en' => 'Oxygen Saturation',
            'label_ar' => 'تشبع الأكسجين',
            'default_unit' => '%',
            'supports_secondary_value' => false,
            'is_primary' => true,
        ],
        'heart_rate' => [
            'label_en' => 'Heart Rate',
            'label_ar' => 'معدل نبض القلب',
            'default_unit' => 'bpm',
            'supports_secondary_value' => false,
            'is_primary' => true,
        ],
        'respiratory_rate' => [
            'label_en' => 'Respiratory Rate',
            'label_ar' => 'معدل التنفس',
            'default_unit' => 'breaths/min',
            'supports_secondary_value' => false,
            'is_primary' => false,
        ],
    ];

    public function up(): void
    {
        $existingTypes = DB::table('vital_signs')
            ->distinct()
            ->pluck('vital_type')
            ->all();

        $unknownTypes = array_diff($existingTypes, array_keys($this->types));

        if ($unknownTypes !== []) {
            throw new \RuntimeException(
                'Unknown vital type codes exist. Map them before running this migration: '
                . implode(', ', $unknownTypes)
            );
        }

        Schema::create('vital_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('label_en', 100);
            $table->string('label_ar', 100);
            $table->string('default_unit', 30)->nullable();
            $table->boolean('supports_secondary_value')->default(false);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $rows = [];

        foreach ($this->types as $code => $type) {
            $rows[] = [
                'code' => $code,
                'label_en' => $type['label_en'],
                'label_ar' => $type['label_ar'],
                'default_unit' => $type['default_unit'],
                'supports_secondary_value' => $type['supports_secondary_value'],
                'is_primary' => $type['is_primary'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('vital_types')->insert($rows);

        Schema::table('vital_signs', function (Blueprint $table) {
            $table->foreignId('vital_type_id')
                ->nullable()
                ->after('vital_type')
                ->constrained('vital_types')
                ->restrictOnDelete();

            $table->index([
                'admission_id',
                'vital_type_id',
                'measured_at',
            ], 'vital_signs_admission_type_time_index');
        });

        foreach ($this->types as $code => $type) {
            $typeId = DB::table('vital_types')
                ->where('code', $code)
                ->value('id');

            DB::table('vital_signs')
                ->where('vital_type', $code)
                ->update(['vital_type_id' => $typeId]);
        }
    }

    public function down(): void
    {
        Schema::table('vital_signs', function (Blueprint $table) {
            $table->dropIndex('vital_signs_admission_type_time_index');
            $table->dropForeign(['vital_type_id']);
            $table->dropColumn('vital_type_id');
        });

        Schema::dropIfExists('vital_types');
    }
};
