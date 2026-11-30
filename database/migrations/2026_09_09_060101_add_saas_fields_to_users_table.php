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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id')->nullable()->after('id')->index();
        });

        $this->changeRoleColumn(['super_admin', 'admin', 'user']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('organization_id');
        });

        $this->changeRoleColumn(['admin', 'user']);
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function changeRoleColumn(array $roles): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

            Schema::table('users', function (Blueprint $table): void {
                $table->string('role')->default('user')->change();
            });

            $allowedRoles = collect($roles)
                ->map(fn (string $role): string => "'".str_replace("'", "''", $role)."'")
                ->implode(', ');

            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ({$allowedRoles}))");

            return;
        }

        Schema::table('users', function (Blueprint $table) use ($roles): void {
            $table->enum('role', $roles)->default('user')->change();
        });
    }
};
