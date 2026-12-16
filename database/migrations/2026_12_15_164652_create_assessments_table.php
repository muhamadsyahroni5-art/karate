<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessed_by')->constrained('users')->restrictOnDelete();
            $table->date('period');
            $table->enum('phase', ['general_prep', 'specific_prep', 'competition', 'recovery'])->nullable();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->decimal('overall_score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['athlete_id', 'period']);
            $table->index(['athlete_id', 'period']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE assessments ADD CONSTRAINT chk_assessments_overall_score CHECK (overall_score IS NULL OR (overall_score >= 0 AND overall_score <= 100))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
