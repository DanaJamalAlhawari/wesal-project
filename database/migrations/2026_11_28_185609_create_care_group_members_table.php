<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_group_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('care_group_id')
                ->constrained('care_groups')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('member_role', 50)->default('member');

            $table->dateTime('joined_at')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['care_group_id', 'user_id']);

            $table->unique(['care_group_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_group_members');
    }
};