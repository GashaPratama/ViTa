<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gym_recommendations', function (Blueprint $table) {
            $table->text('ai_reasoning')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('gym_recommendations')->whereNull('ai_reasoning')->exists()) {
            throw new RuntimeException('Cannot restore the required ai_reasoning column while recommendations have no reasoning.');
        }

        Schema::table('gym_recommendations', function (Blueprint $table) {
            $table->text('ai_reasoning')->nullable(false)->change();
        });
    }
};
