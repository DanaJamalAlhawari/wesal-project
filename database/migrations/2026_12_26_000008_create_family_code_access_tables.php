<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_access_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->unique()->constrained('patients')->restrictOnDelete();
            $table->string('code_hash', 64)->unique();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('normalized_name', 100);
            $table->string('relationship', 30);
            $table->string('relationship_other', 100)->nullable();
            $table->unsignedInteger('code_version');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['patient_id', 'normalized_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_members');
        Schema::dropIfExists('family_access_codes');
    }
};
