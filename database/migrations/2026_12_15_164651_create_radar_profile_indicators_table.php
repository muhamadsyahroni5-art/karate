<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radar_profile_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radar_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('indicator_id')->constrained()->cascadeOnDelete();
            $table->string('axis_label')->nullable();
            $table->unsignedTinyInteger('axis_order');

            $table->unique(['radar_profile_id', 'indicator_id']);
            $table->unique(['radar_profile_id', 'axis_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radar_profile_indicators');
    }
};
