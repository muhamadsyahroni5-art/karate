<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('indicator_id')->constrained()->restrictOnDelete();
            $table->decimal('raw_value', 8, 2);
            $table->decimal('normalized_score', 5, 2);
            $table->foreignId('norm_id')->nullable()->constrained('indicator_norms')->nullOnDelete();

            $table->unique(['assessment_id', 'indicator_id']);
            $table->index(['indicator_id', 'assessment_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE assessment_scores ADD CONSTRAINT chk_assessment_scores_normalized CHECK (normalized_score >= 0 AND normalized_score <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_scores');
    }
};
