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
        Schema::create('job_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('analysis_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 100);
            $table->string('url', 2048);
            $table->string('url_hash', 40);
            $table->string('title');
            $table->string('company')->nullable();
            $table->string('location')->nullable();
            $table->longText('description');
            $table->string('status', 16)->default('new');
            $table->string('verdict', 16)->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'url_hash']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_candidates');
    }
};
