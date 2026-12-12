<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rows that predate accounts keep a null owner until the first user
     * registers and claims them (see RegisteredUserController).
     */
    public function up(): void
    {
        foreach (['profiles', 'llm_settings'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->unique()->constrained()->cascadeOnDelete();
            });
        }

        foreach (['resumes', 'analyses'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('sync_token', 64)->nullable()->unique()->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['profiles', 'llm_settings', 'resumes', 'analyses'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['sync_token']);
            $table->dropColumn('sync_token');
        });
    }
};
