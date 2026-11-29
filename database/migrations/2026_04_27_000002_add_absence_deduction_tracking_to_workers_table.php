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
        if (! Schema::hasColumn('workers', 'last_absence_deduction_on')) {
            Schema::table('workers', function (Blueprint $table) {
                $table->date('last_absence_deduction_on')->nullable()->after('profile_picture');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('workers', 'last_absence_deduction_on')) {
            Schema::table('workers', function (Blueprint $table) {
                $table->dropColumn('last_absence_deduction_on');
            });
        }
    }
};
