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
        Schema::table('organizations', function (Blueprint $table): void {
            $table->foreignId('parent_company_id')
                ->nullable()
                ->after('is_company')
                ->constrained('organizations')
                ->nullOnDelete();
        });

        $companyId = DB::table('organizations')
            ->where('slug', config('platform.default_organization_slug', 'julz-gold-ore-mining'))
            ->value('id');

        if ($companyId !== null) {
            DB::table('organizations')
                ->where('is_company', false)
                ->whereNull('parent_company_id')
                ->update(['parent_company_id' => $companyId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_company_id');
        });
    }
};
