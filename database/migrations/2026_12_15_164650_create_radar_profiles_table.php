<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radar_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dojo_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('discipline', ['kata', 'kumite', 'both'])->default('both');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radar_profiles');
    }
};
