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
        Schema::table('tailored_resumes', function (Blueprint $table) {
            $table->json('sections')->nullable()->after('content');
            $table->longText('raw')->nullable()->after('sections');
            $table->string('parse_error')->nullable()->after('raw');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tailored_resumes', function (Blueprint $table) {
            $table->dropColumn(['sections', 'raw', 'parse_error']);
        });
    }
};
