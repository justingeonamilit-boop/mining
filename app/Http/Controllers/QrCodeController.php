<?php

namespace App\Http\Controllers;

use App\Models\Worker;
use Illuminate\Http\JsonResponse;

class QrCodeController extends Controller
{
    /**
     * Generate QR code data URL for an employee
     */
    public function generate(string $employeeId): JsonResponse
    {
        $employeeId = strtoupper(trim($employeeId));

        $worker = Worker::where('employee_id', $employeeId)->first();

        if (! $worker) {
            return response()->json([
                'success' => false,
                'message' => "Employee {$employeeId} not found",
            ], 404);
        }

        // Generate QR code URL that will redirect to check-in/out
        $qrUrl = url('/scan/'.$employeeId);

        return response()->json([
            'success' => true,
            'data' => [
                'employee_id' => $worker->employee_id,
                'name' => $worker->name,
                'qr_url' => $qrUrl,
                'qr_data' => $qrUrl, // For JavaScript QR code generation
            ],
        ]);
    }

    /**
     * Get QR code for all employees (for admin)
     */
    public function getAll(): JsonResponse
    {
        // Get all workers, not just active ones
        $workers = Worker::orderBy('employee_id')->get();

        $qrCodes = $workers->map(function ($worker) {
            $qrUrl = url('/scan/'.$worker->employee_id);

            return [
                'employee_id' => $worker->employee_id,
                'name' => $worker->name,
                'department' => $worker->department,
                'location' => $worker->location,
                'status' => $worker->status,
                'qr_url' => $qrUrl,
                'qr_data' => $qrUrl,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $qrCodes,
        ]);
    }
}
