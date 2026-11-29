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
        if (! Schema::hasColumn('workers', 'organization_id')) {
            Schema::table('workers', function (Blueprint $table) {
                $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('attendance_logs', 'organization_id')) {
            Schema::table('attendance_logs', function (Blueprint $table) {
                $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('payroll_settings', 'organization_id')) {
            Schema::table('payroll_settings', function (Blueprint $table) {
                $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        $organizationId = DB::table('organizations')
            ->where('slug', 'julz-gold-ore-mining')
            ->value('id');

        if ($organizationId !== null) {
            DB::table('workers')->whereNull('organization_id')->update(['organization_id' => $organizationId]);
            DB::table('attendance_logs')->whereNull('organization_id')->update(['organization_id' => $organizationId]);
            DB::table('payroll_settings')->whereNull('organization_id')->update(['organization_id' => $organizationId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('payroll_settings', 'organization_id')) {
            Schema::table('payroll_settings', function (Blueprint $table) {
                $table->dropConstrainedForeignId('organization_id');
            });
        }

        if (Schema::hasColumn('attendance_logs', 'organization_id')) {
            Schema::table('attendance_logs', function (Blueprint $table) {
                $table->dropConstrainedForeignId('organization_id');
            });
        }

        if (Schema::hasColumn('workers', 'organization_id')) {
            Schema::table('workers', function (Blueprint $table) {
                $table->dropConstrainedForeignId('organization_id');
            });
        }
    }
};
