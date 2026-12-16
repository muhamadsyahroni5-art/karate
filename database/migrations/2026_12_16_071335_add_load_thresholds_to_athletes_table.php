<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('athletes', function (Blueprint $table) {
            $table->decimal('load_spike_threshold', 4, 3)->nullable()->after('status');
            $table->unsignedInteger('load_spike_min_load')->nullable()->after('load_spike_threshold');
        });
    }

    public function down(): void
    {
        Schema::table('athletes', function (Blueprint $table) {
            $table->dropColumn(['load_spike_threshold', 'load_spike_min_load']);
        });
    }
};
