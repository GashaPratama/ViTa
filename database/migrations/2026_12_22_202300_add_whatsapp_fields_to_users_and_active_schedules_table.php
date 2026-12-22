<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone_number')->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('phone_number');
        });

        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->timestamp('wa_notified_at')->nullable()->after('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone_number']);
            $table->dropColumn(['phone_number', 'phone_verified_at']);
        });

        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->dropColumn('wa_notified_at');
        });
    }
};
