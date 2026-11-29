<?php

namespace App\Http\Controllers;

use App\Models\PayrollSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PayrollSettingsController extends Controller
{
    /**
     * Get payroll settings
     */
    public function index()
    {
        $settings = PayrollSetting::first();

        // If no settings exist, create default settings
        if (! $settings) {
            $settings = PayrollSetting::create([
                'payday' => 15,
                'tax_rate' => 0.00,
                'sss_rate' => 0.00,
                'philhealth_rate' => 0.00,
                'pagibig_rate' => 0.00,
                'overtime_rate' => 1.25,
                'working_hours_per_day' => 8,
                'working_days_per_week' => 5,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $settings,
        ]);
    }

    /**
     * Update payroll settings
     */
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payday' => 'required|integer|min:1|max:31',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'sss_rate' => 'required|numeric|min:0|max:100',
            'philhealth_rate' => 'required|numeric|min:0|max:100',
            'pagibig_rate' => 'required|numeric|min:0|max:100',
            'overtime_rate' => 'required|numeric|min:1|max:3',
            'working_hours_per_day' => 'required|integer|min:1|max:24',
            'working_days_per_week' => 'required|integer|min:1|max:7',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $settings = PayrollSetting::first();

        if (! $settings) {
            $settings = PayrollSetting::create($request->all());
        } else {
            $settings->update($request->all());
        }

        return response()->json([
            'success' => true,
            'message' => 'Payroll settings updated successfully',
            'data' => $settings,
        ]);
    }
}
