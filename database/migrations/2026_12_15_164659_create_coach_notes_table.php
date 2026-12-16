<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('training_session_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->boolean('is_shared')->default(false);
            $table->string('video_url')->nullable();
            $table->string('video_timestamp')->nullable();
            $table->timestamps();

            $table->index(['athlete_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_notes');
    }
};
