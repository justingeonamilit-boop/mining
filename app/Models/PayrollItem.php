<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_run_id',
        'worker_id',
        'employee_id',
        'worker_name',
        'monthly_salary',
        'base_pay',
        'overtime_pay',
        'absence_deduction',
        'late_deduction',
        'other_deductions',
        'net_pay',
        'worked_minutes',
        'overtime_minutes',
        'late_minutes',
        'absent_days',
        'payable_days',
        'exempt_dates',
        'daily_records',
    ];

    protected $casts = [
        'exempt_dates' => 'array',
        'daily_records' => 'array',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}
