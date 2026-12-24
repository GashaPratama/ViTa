<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ai_token_usages', 'vibot_api_tokens')) {
            Schema::table('ai_token_usages', function (Blueprint $table): void {
                $table->unsignedBigInteger('vibot_api_tokens')->default(0)->after('vibot_tokens');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ai_token_usages', 'vibot_api_tokens')) {
            Schema::table('ai_token_usages', function (Blueprint $table): void {
                $table->dropColumn('vibot_api_tokens');
            });
        }
    }
};
