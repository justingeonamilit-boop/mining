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
        Schema::create('payroll_settings', function (Blueprint $table) {
            $table->id();
            $table->integer('payday')->default(15); // Day of month for payday
            $table->decimal('tax_rate', 5, 2)->default(0.00); // Tax rate percentage
            $table->decimal('sss_rate', 5, 2)->default(0.00); // SSS rate percentage
            $table->decimal('philhealth_rate', 5, 2)->default(0.00); // PhilHealth rate percentage
            $table->decimal('pagibig_rate', 5, 2)->default(0.00); // Pag-IBIG rate percentage
            $table->decimal('overtime_rate', 5, 2)->default(1.25); // Overtime multiplier (1.25 = 125%)
            $table->integer('working_hours_per_day')->default(8); // Standard working hours
            $table->integer('working_days_per_week')->default(5); // Standard working days
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_settings');
    }
};
