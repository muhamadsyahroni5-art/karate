<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['present', 'absent', 'excused', 'injured'])->default('present');
            $table->unsignedTinyInteger('rpe')->nullable();
            $table->integer('srpe_load')->nullable();

            $table->unique(['training_session_id', 'athlete_id']);
            $table->index(['athlete_id', 'training_session_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE session_attendances ADD CONSTRAINT chk_session_attendances_rpe CHECK (rpe IS NULL OR (rpe >= 1 AND rpe <= 10))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_attendances');
    }
};
