<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('system_settings')) {
            $existing = DB::table('system_settings')->get();
            foreach ($existing as $row) {
                DB::table('settings')->updateOrInsert(
                    ['key' => $row->key],
                    [
                        'value' => $row->value,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ],
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
