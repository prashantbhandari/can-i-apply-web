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
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->string('job_title', 200)->nullable();
            $table->longText('job_text');
            $table->string('verdict', 16)->nullable()->index();
            $table->json('result')->nullable();
            $table->longText('raw')->nullable();
            $table->string('parse_error')->nullable();
            $table->string('provider', 32);
            $table->string('model', 100);
            $table->string('profile_fingerprint', 40);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
