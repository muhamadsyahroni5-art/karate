<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('athlete_guardians', function (Blueprint $table) {
            $table->timestamp('consent_given_at')->nullable()->after('relationship');
        });
    }

    public function down(): void
    {
        Schema::table('athlete_guardians', function (Blueprint $table) {
            $table->dropColumn('consent_given_at');
        });
    }
};
