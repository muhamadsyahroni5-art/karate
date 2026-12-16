<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicator_norms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained()->cascadeOnDelete();
            $table->enum('gender', ['M', 'F', 'ALL'])->default('ALL');
            $table->unsignedSmallInteger('age_min')->default(0);
            $table->unsignedSmallInteger('age_max')->default(99);
            $table->string('weight_class')->nullable();
            $table->decimal('worst_value', 8, 2);
            $table->decimal('best_value', 8, 2);

            $table->index(['indicator_id', 'gender', 'age_min', 'age_max'], 'indicator_norms_lookup_index');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE indicator_norms ADD CONSTRAINT chk_indicator_norms_best_worst CHECK (best_value <> worst_value)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('indicator_norms');
    }
};
