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
        if (Schema::hasTable('organizations')) {
            Schema::table('organizations', function (Blueprint $table) {
                if (! Schema::hasColumn('organizations', 'contact_email')) {
                    $table->string('contact_email')->nullable()->after('slug');
                }

                if (! Schema::hasColumn('organizations', 'status')) {
                    $table->string('status')->default('active')->index()->after('contact_email');
                }

                if (! Schema::hasColumn('organizations', 'subscription_plan_id')) {
                    $table->unsignedBigInteger('subscription_plan_id')->nullable()->index()->after('status');
                }

                if (! Schema::hasColumn('organizations', 'subscription_status')) {
                    $table->string('subscription_status')->default('trial')->index()->after('subscription_plan_id');
                }

                if (! Schema::hasColumn('organizations', 'payment_status')) {
                    $table->string('payment_status')->default('pending')->index()->after('subscription_status');
                }

                if (! Schema::hasColumn('organizations', 'subscription_renews_at')) {
                    $table->date('subscription_renews_at')->nullable()->after('payment_status');
                }
            });

            return;
        }

        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('contact_email')->nullable();
            $table->string('status')->default('active')->index();
            $table->unsignedBigInteger('subscription_plan_id')->nullable()->index();
            $table->string('subscription_status')->default('trial')->index();
            $table->string('payment_status')->default('pending')->index();
            $table->date('subscription_renews_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('organizations')) {
            Schema::table('organizations', function (Blueprint $table) {
                $columns = ['contact_email', 'status', 'subscription_plan_id', 'subscription_status', 'payment_status', 'subscription_renews_at'];

                foreach ($columns as $column) {
                    if (Schema::hasColumn('organizations', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
