<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wellness_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->date('log_date');
            $table->decimal('sleep_hours', 4, 1)->nullable();
            $table->unsignedTinyInteger('sleep_quality');
            $table->unsignedTinyInteger('fatigue');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['athlete_id', 'log_date']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE wellness_logs ADD CONSTRAINT chk_wellness_logs_sleep_quality CHECK (sleep_quality >= 1 AND sleep_quality <= 5)');
            DB::statement('ALTER TABLE wellness_logs ADD CONSTRAINT chk_wellness_logs_fatigue CHECK (fatigue >= 1 AND fatigue <= 10)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wellness_logs');
    }
};
