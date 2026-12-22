<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_logs', function (Blueprint $table): void {
            $table->string('trigger_source', 50)->change();
        });
    }

    public function down(): void
    {
        Schema::table('agent_logs', function (Blueprint $table): void {
            $table->enum('trigger_source', ['voice', 'chat', 'profile_update', 'hitl_approval'])->change();
        });
    }
};
