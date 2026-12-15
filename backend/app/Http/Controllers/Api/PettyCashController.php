<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\PettyCashEntry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PettyCashController extends Controller
{
    public const CATEGORIES = [
        'Supplies',
        'Transport & Delivery',
        'Utilities',
        'Packaging',
        'Staff Refreshment',
        'Maintenance',
        'Float Top-Up',
        'Miscellaneous',
    ];

    public function index(): JsonResponse
    {
        $entries = PettyCashEntry::latest('id')->limit(100)->get();
        $topups = (float) $entries->where('entry_type', 'float_topup')->where('status', 'approved')->sum('amount');
        $spent = (float) $entries->where('entry_type', 'disbursement')->where('status', 'approved')->sum('amount');
        $pending = (float) $entries->where('status', 'pending')->sum('amount');

        return response()->json([
            'entries' => $entries,
            'categories' => self::CATEGORIES,
            'summary' => [
                'float_balance' => round($topups - $spent, 2),
                'total_disbursed' => round($spent, 2),
                'pending_amount' => round($pending, 2),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'entry_type' => ['nullable', 'in:disbursement,float_topup'],
            'incurred_on' => ['nullable', 'date'],
        ]);

        $branch = Branch::first();
        $actor = $this->resolveActor($request);
        $entryType = $validated['entry_type'] ?? 'disbursement';
        $autoApprove = $entryType === 'float_topup' || in_array($actor?->role, ['owner', 'manager'], true);

        $entry = PettyCashEntry::create([
            'branch_id' => $branch?->id ?? 1,
            'user_id' => $actor?->id,
            'requested_by_name' => $actor?->name ?? 'Branch Staff',
            'category' => trim($validated['category']),
            'description' => trim($validated['description']),
            'amount' => (float) $validated['amount'],
            'entry_type' => $entryType,
            'status' => $autoApprove ? 'approved' : 'pending',
            'approved_by_name' => $autoApprove ? ($actor?->name ?? 'Manager') : null,
            'incurred_on' => $validated['incurred_on'] ?? now()->toDateString(),
        ]);

        return response()->json([
            'message' => $entryType === 'float_topup'
                ? 'Petty cash float topped up.'
                : ($autoApprove ? 'Petty cash disbursement recorded.' : 'Petty cash request submitted for manager approval.'),
            'entry' => $entry,
        ], 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $entry = PettyCashEntry::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
        ]);
        $actor = $this->resolveActor($request);

        $entry->update([
            'status' => $validated['status'],
            'approved_by_name' => $actor?->name ?? 'Manager',
        ]);

        return response()->json([
            'message' => "Petty cash entry marked as {$validated['status']}.",
            'entry' => $entry->fresh(),
        ]);
    }

    private function resolveActor(Request $request): ?User
    {
        if ($request->user()) {
            return $request->user();
        }
        $id = $request->header('X-Adom-User-Id');
        if ($id && is_numeric($id)) {
            return User::find((int) $id);
        }

        return User::first();
    }
}
