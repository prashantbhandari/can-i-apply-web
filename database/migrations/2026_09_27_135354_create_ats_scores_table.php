<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ats_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tailored_resume_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('breakdown')->nullable();
            $table->longText('raw')->nullable();
            $table->string('parse_error')->nullable();
            $table->string('provider', 32);
            $table->string('model', 100);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ats_scores');
    }
};
