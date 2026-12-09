<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Sale;
use App\Models\SalesClosing;
use App\Models\SyncOutbox;
use App\Services\AuditChainService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClosingController extends Controller
{
    public function __construct(
        private readonly AuditChainService $audit
    ) {}

    /**
     * List submitted Sales Closings (EOD / EOW / EOM / EOY) and unsubmitted sales counts.
     */
    public function index(): JsonResponse
    {
        $unsubmittedSales = Sale::where('status', 'completed')
            ->where('approval_status', 'unsubmitted')
            ->get();

        return response()->json([
            'closings' => SalesClosing::with('branch:id,code,name')->latest('id')->limit(60)->get(),
            'unsubmitted' => [
                'invoice_count' => $unsubmittedSales->count(),
                'gross_sales' => round((float) $unsubmittedSales->sum('total_amount'), 2),
                'cash_total' => round((float) $unsubmittedSales->where('primary_payment_method', 'cash')->sum('total_amount'), 2),
                'card_total' => round((float) $unsubmittedSales->where('primary_payment_method', 'card')->sum('total_amount'), 2),
                'mobile_total' => round((float) $unsubmittedSales->where('primary_payment_method', 'mobile')->sum('total_amount'), 2),
                'khata_total' => round((float) $unsubmittedSales->where('primary_payment_method', 'khata')->sum('total_amount'), 2),
            ],
        ]);
    }

    /**
     * Preview sales eligible for closing in the selected period (EOD / EOW / EOM / EOY).
     */
    public function preview(Request $request): JsonResponse
    {
        $period = $request->query('period', 'eod');
        if (! in_array($period, ['eod', 'eow', 'eom', 'eoy'], true)) {
            $period = 'eod';
        }

        [$start, $end] = $this->resolvePeriodRange($period);

        $sales = Sale::with('payments')
            ->where('status', 'completed')
            ->where('approval_status', 'unsubmitted')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $totals = $this->summarizeSales($sales);

        return response()->json([
            'period_type' => $period,
            'period_label' => $this->periodLabel($period),
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'summary' => $totals,
            'invoices' => $sales->map(fn (Sale $s) => [
                'id' => $s->id,
                'invoice_no' => $s->invoice_no,
                'total_amount' => (float) $s->total_amount,
                'payment_method' => $s->primary_payment_method,
                'created_at' => $s->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * Submit an EOD / EOW / EOM / EOY sales closing batch for Manager approval.
     * Sales remain held on MySQL Client until Manager approves the closing!
     */
    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period_type' => ['required', 'in:eod,eow,eom,eoy'],
            'counted_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $branch = Branch::firstOrFail();
        $user = $request->user()
            ?? ($request->header('X-Adom-User-Id') ? \App\Models\User::find((int) $request->header('X-Adom-User-Id')) : null)
            ?? ($request->header('X-Adom-User-Email') ? \App\Models\User::where('email', $request->header('X-Adom-User-Email'))->first() : null)
            ?? \App\Models\User::first();

        $submitterName = $user?->name ?? 'Branch Staff';
        $submitterDesignation = $user?->designation ?: ucfirst($user?->role ?? 'Staff');
        $submitterShift = $user?->assigned_shift ?: 'morning';

        $period = $validated['period_type'];
        [$start, $end] = $this->resolvePeriodRange($period);

        $sales = Sale::with('payments')
            ->where('status', 'completed')
            ->where('approval_status', 'unsubmitted')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        if ($sales->isEmpty()) {
            return response()->json([
                'message' => 'No unsubmitted completed sales found for '.$this->periodLabel($period).'.',
            ], 422);
        }

        $totals = $this->summarizeSales($sales);
        $countedCash = round((float) $validated['counted_cash'], 2);
        $variance = round($countedCash - $totals['cash_total'], 2);
        $closingNo = sprintf('CLS-%s-%s-%s', strtoupper($period), now()->format('Ymd'), Str::upper(Str::random(4)));

        $result = DB::connection('mysql_client')->transaction(function () use (
            $branch, $user, $period, $start, $end, $sales, $totals, $countedCash, $variance, $closingNo, $validated,
            $submitterName, $submitterDesignation, $submitterShift
        ) {
            $closing = SalesClosing::create([
                'closing_no' => $closingNo,
                'branch_id' => $branch->id,
                'period_type' => $period,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'invoice_count' => $totals['invoice_count'],
                'gross_sales' => $totals['gross_sales'],
                'cash_total' => $totals['cash_total'],
                'card_total' => $totals['card_total'],
                'mobile_total' => $totals['mobile_total'],
                'khata_total' => $totals['khata_total'],
                'counted_cash' => $countedCash,
                'cash_variance' => $variance,
                'status' => 'pending_approval',
                'submitted_by' => $user?->id,
                'notes' => $validated['notes'] ?? null,
                'synced_to_central' => false,
            ]);

            $approval = ApprovalRequest::create([
                'branch_id' => $branch->id,
                'entity_type' => 'sales_closing',
                'entity_id' => $closing->id,
                'reference_no' => $closingNo,
                'title' => sprintf('%s Sales Closing (%d invoices · GH₵ %s)', $this->periodLabel($period), $totals['invoice_count'], number_format($totals['gross_sales'], 2)),
                'period_type' => $period,
                'summary_json' => [
                    'closing_no' => $closingNo,
                    'period_label' => $this->periodLabel($period),
                    'period_start' => $start->toDateString(),
                    'period_end' => $end->toDateString(),
                    'invoice_count' => $totals['invoice_count'],
                    'gross_sales' => $totals['gross_sales'],
                    'cash_total' => $totals['cash_total'],
                    'card_total' => $totals['card_total'],
                    'mobile_total' => $totals['mobile_total'],
                    'khata_total' => $totals['khata_total'],
                    'counted_cash' => $countedCash,
                    'cash_variance' => $variance,
                    'notes' => $validated['notes'] ?? null,
                ],
                'status' => 'pending',
                'submitted_by' => $user?->id,
                'submitted_by_name' => $submitterName,
                'submitted_by_designation' => $submitterDesignation,
                'submitted_by_shift' => $submitterShift,
            ]);

            Sale::whereIn('id', $sales->pluck('id'))->update([
                'sales_closing_id' => $closing->id,
                'approval_status' => 'pending_approval',
            ]);

            SyncOutbox::where('entity_type', 'sale')
                ->whereIn('entity_uuid', $sales->pluck('sync_uuid'))
                ->where('status', 'pending')
                ->update([
                    'approval_status' => 'pending_approval',
                    'approval_request_id' => $approval->id,
                ]);

            $this->audit->log($branch->id, 'closing.submitted', 'sales_closing', $closingNo, [
                'period_type' => $period,
                'invoice_count' => $totals['invoice_count'],
                'gross_sales' => $totals['gross_sales'],
                'cash_variance' => $variance,
                'designation' => $submitterDesignation,
                'shift' => $submitterShift,
            ], $user?->id, $submitterName);

            return ['closing' => $closing, 'approval' => $approval];
        });

        return response()->json([
            'message' => $this->periodLabel($period).' closing submitted for manager approval.',
            'closing' => $result['closing'],
            'approval' => $result['approval'],
        ], 201);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriodRange(string $period): array
    {
        $now = now();

        return match ($period) {
            'eod' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'eow' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'eom' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'eoy' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            'eod' => 'End of Day (EOD)',
            'eow' => 'End of Week (EOW)',
            'eom' => 'End of Month (EOM)',
            'eoy' => 'End of Year (EOY)',
            default => strtoupper($period),
        };
    }

    private function summarizeSales($sales): array
    {
        $cash = 0.0;
        $card = 0.0;
        $mobile = 0.0;
        $khata = 0.0;

        foreach ($sales as $sale) {
            if ($sale->payments && $sale->payments->isNotEmpty()) {
                foreach ($sale->payments as $p) {
                    $amt = (float) $p->amount;
                    match ($p->method) {
                        'cash' => $cash += max(0, $amt - (float) $sale->change_amount),
                        'card' => $card += $amt,
                        'mobile', 'wallet' => $mobile += $amt,
                        'khata' => $khata += $amt,
                        default => null,
                    };
                }
            } else {
                $amt = (float) $sale->total_amount;
                match ($sale->primary_payment_method) {
                    'cash' => $cash += $amt,
                    'card' => $card += $amt,
                    'mobile', 'wallet' => $mobile += $amt,
                    'khata' => $khata += $amt,
                    default => $cash += $amt,
                };
            }
        }

        return [
            'invoice_count' => $sales->count(),
            'gross_sales' => round((float) $sales->sum('total_amount'), 2),
            'cash_total' => round($cash, 2),
            'card_total' => round($card, 2),
            'mobile_total' => round($mobile, 2),
            'khata_total' => round($khata, 2),
        ];
    }
}
