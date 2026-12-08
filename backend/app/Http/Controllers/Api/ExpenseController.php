<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Expense;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly SyncOutboxRecorder $outbox
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'expenses' => Expense::latest('incurred_on')->limit(50)->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['nullable', 'in:cash,card,mobile,bank'],
            'incurred_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $branch = Branch::firstOrFail();

        $expense = Expense::create([
            ...$validated,
            'branch_id' => $branch->id,
            'user_id' => $request->user()?->id,
            'payment_method' => $validated['payment_method'] ?? 'cash',
            'incurred_on' => $validated['incurred_on'] ?? now()->toDateString(),
        ]);

        $this->outbox->record('expense', $expense->sync_uuid, 'append', [
            'category' => $expense->category,
            'title' => $expense->title,
            'amount' => (float) $expense->amount,
            'payment_method' => $expense->payment_method,
            'incurred_on' => $expense->incurred_on->format('Y-m-d'),
        ], $branch->code);

        return response()->json(['expense' => $expense], 201);
    }
}
