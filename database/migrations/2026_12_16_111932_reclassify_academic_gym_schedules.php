<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('active_schedules')
                ->where('category', 'gym')
                ->where(fn (Builder $query) => $this->academicTitleConditions($query, 'title'))
                ->update(['category' => 'deep_work', 'focus_area' => null, 'location' => null]);

            DB::table('gym_recommendations')
                ->where('activity_category', 'gym')
                ->where(fn (Builder $query) => $this->academicTitleConditions($query, 'workout_type'))
                ->update(['activity_category' => 'deep_work', 'focus_area' => null, 'location' => null]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data reclassification cannot be safely reversed because some records may be created after this migration.
    }

    private function academicTitleConditions(Builder $query, string $column): Builder
    {
        foreach (['alpro', 'algoritma', 'pemrograman', 'coding', 'ngoding', 'kuliah', 'matkul', 'tugas', 'pekerjaan', 'proyek', 'meeting', 'rapat', 'presentasi', 'ujian', 'live coding', 'deep work'] as $keyword) {
            $query->orWhere($column, 'like', '%'.$keyword.'%');
        }

        return $query;
    }
};
