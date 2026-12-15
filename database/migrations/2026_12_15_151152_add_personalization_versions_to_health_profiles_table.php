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
        Schema::table('health_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('profile_version')->default(0);
            $table->unsignedBigInteger('personalized_profile_version')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('health_profiles', function (Blueprint $table) {
            $table->dropColumn(['profile_version', 'personalized_profile_version']);
        });
    }
};
