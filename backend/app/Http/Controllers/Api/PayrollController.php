<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\PayrollRecord;
use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(
        private readonly AuditChainService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $period = $request->query('period');
        $query = PayrollRecord::latest('id');
        if ($period) {
            $query->where('pay_period', $period);
        }

        $records = $query->limit(100)->get();

        return response()->json([
            'records' => $records,
            'summary' => [
                'total_payroll' => round((float) $records->sum('net_pay'), 2),
                'paid_count' => $records->where('status', 'paid')->count(),
                'draft_count' => $records->where('status', 'draft')->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'employee_name' => ['required', 'string', 'max:120'],
            'designation' => ['nullable', 'string', 'max:100'],
            'pay_period' => ['required', 'string', 'max:16'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $branch = Branch::first();
        $base = (float) $validated['base_salary'];
        $bonus = (float) ($validated['bonus'] ?? 0);
        $otHours = (float) ($validated['overtime_hours'] ?? 0);
        $otRate = (float) ($validated['overtime_rate'] ?? 0);
        $otPay = round($otHours * $otRate, 2);
        $deductions = (float) ($validated['deductions'] ?? 0);
        $netPay = max(0, round($base + $bonus + $otPay - $deductions, 2));

        $record = PayrollRecord::create([
            'branch_id' => $branch?->id ?? 1,
            'user_id' => $validated['user_id'] ?? null,
            'employee_name' => trim($validated['employee_name']),
            'designation' => $validated['designation'] ?? 'Staff',
            'pay_period' => $validated['pay_period'],
            'base_salary' => $base,
            'bonus' => $bonus,
            'overtime_hours' => $otHours,
            'overtime_rate' => $otRate,
            'overtime_pay' => $otPay,
            'deductions' => $deductions,
            'net_pay' => $netPay,
            'status' => 'draft',
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->audit->log($branch?->id ?? 1, 'payroll.create', 'payroll', (string) $record->id, [
            'employee' => $record->employee_name,
            'period' => $record->pay_period,
            'net_pay' => $record->net_pay,
        ], null, $request->user()?->name ?? 'HR Admin');

        return response()->json([
            'message' => "Payslip created for {$record->employee_name} (Net: GH₵ ".number_format($record->net_pay, 2).').',
            'record' => $record,
        ], 201);
    }

    public function markPaid(Request $request, int $id): JsonResponse
    {
        $record = PayrollRecord::findOrFail($id);
        $record->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return response()->json([
            'message' => "Marked {$record->employee_name}'s {$record->pay_period} payroll as PAID.",
            'record' => $record->fresh(),
        ]);
    }
}
