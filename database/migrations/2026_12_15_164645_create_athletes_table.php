<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('athletes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dojo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('coach_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('full_name');
            $table->date('birth_date');
            $table->enum('gender', ['M', 'F']);
            $table->decimal('weight_kg', 5, 2);
            $table->string('belt_rank');
            $table->enum('discipline', ['kata', 'kumite', 'both'])->default('both');
            $table->enum('status', ['active', 'injured', 'inactive'])->default('active');
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['dojo_id', 'status']);
            $table->index('coach_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('athletes');
    }
};
