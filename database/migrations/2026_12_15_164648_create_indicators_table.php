<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('indicator_categories')->restrictOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('unit');
            $table->text('guidance')->nullable();
            $table->enum('direction', ['higher_is_better', 'lower_is_better']);
            $table->enum('input_type', ['measured', 'coach_rating', 'questionnaire', 'computed']);
            $table->enum('discipline_scope', ['all', 'kata', 'kumite'])->default('all');
            $table->decimal('default_weight', 5, 2)->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicators');
    }
};
