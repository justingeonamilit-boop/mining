
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            if (!Schema::hasColumn('workers', 'shift_start_time')) {
                $table->time('shift_start_time')->nullable();
            }

            if (!Schema::hasColumn('workers', 'shift_end_time')) {
                $table->time('shift_end_time')->nullable();
            }

            if (!Schema::hasColumn('workers', 'shift_break_minutes')) {
                $table->unsignedSmallInteger('shift_break_minutes')->default(60);
            }

            if (!Schema::hasColumn('workers', 'work_days')) {
                $table->json('work_days')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $columns = [
                'shift_start_time',
                'shift_end_time',
                'shift_break_minutes',
                'work_days',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('workers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

