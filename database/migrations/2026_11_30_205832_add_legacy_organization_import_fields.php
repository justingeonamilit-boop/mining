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
        Schema::table('organizations', function (Blueprint $table): void {
            if (! Schema::hasColumn('organizations', 'plan')) {
                $table->string('plan')->default('trial');
            }

            if (! Schema::hasColumn('organizations', 'seat_limit')) {
                $table->unsignedInteger('seat_limit')->default(25);
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'active_organization_id')) {
                $table->unsignedBigInteger('active_organization_id')->nullable()->index();
            }
        });

        if (! Schema::hasTable('organization_user')) {
            Schema::create('organization_user', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('organization_id');
                $table->unsignedBigInteger('user_id');
                $table->string('role')->default('member');
                $table->timestamps();
                $table->unique(['organization_id', 'user_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organization_user');

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'active_organization_id')) {
                $table->dropColumn('active_organization_id');
            }
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $columns = array_filter(['plan', 'seat_limit'], fn (string $column): bool => Schema::hasColumn('organizations', $column));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
