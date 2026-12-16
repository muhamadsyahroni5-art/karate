<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('athlete_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['injury', 'competition', 'belt_exam', 'other']);
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('result')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['athlete_id', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('athlete_events');
    }
};
