<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('athlete_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->foreignId('indicator_id')->constrained()->cascadeOnDelete();
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->decimal('target_score', 5, 2);

            $table->index(['athlete_id', 'indicator_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE athlete_targets ADD CONSTRAINT chk_athlete_targets_score CHECK (target_score >= 0 AND target_score <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('athlete_targets');
    }
};
