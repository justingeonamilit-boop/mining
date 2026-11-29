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
        if (! Schema::hasColumn('workers', 'birthdate')) {
            Schema::table('workers', function (Blueprint $table) {
                $table->date('birthdate')->nullable()->after('location');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('workers', 'birthdate')) {
            Schema::table('workers', function (Blueprint $table) {
                $table->dropColumn('birthdate');
            });
        }
    }
};
