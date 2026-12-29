<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_transactions')) {
            return;
        }

        Schema::table('payment_transactions', function (Blueprint $table): void {
            if (! Schema::hasColumn('payment_transactions', 'invoice_number')) {
                $table->string('invoice_number', 40)->nullable()->unique()->after('user_id');
            }

            if (! Schema::hasColumn('payment_transactions', 'payment_method')) {
                $table->string('payment_method', 30)->default('qris')->after('amount');
            }

            if (Schema::hasColumn('payment_transactions', 'external_id')) {
                $table->string('external_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payment_transactions')) {
            return;
        }

        Schema::table('payment_transactions', function (Blueprint $table): void {
            if (Schema::hasColumn('payment_transactions', 'invoice_number')) {
                $table->dropUnique(['invoice_number']);
                $table->dropColumn('invoice_number');
            }

            if (Schema::hasColumn('payment_transactions', 'payment_method')) {
                $table->dropColumn('payment_method');
            }
        });
    }
};
