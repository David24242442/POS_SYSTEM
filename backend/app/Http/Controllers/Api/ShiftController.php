<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function __construct(
        private readonly AuditChainService $audit
    ) {}

    public function current(): JsonResponse
    {
        $shift = Shift::with('user:id,name,role')->where('status', 'open')->latest()->first();

        return response()->json(['shift' => $shift]);
    }

    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $branch = Branch::firstOrFail();
        $user = $request->user() ?? User::firstOrFail();

        $shift = Shift::create([
            'branch_id' => $branch->id,
            'user_id' => $user->id,
            'opening_cash' => $validated['opening_cash'],
            'expected_cash' => $validated['opening_cash'],
            'status' => 'open',
            'opened_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->audit->log($branch->id, 'shift.open', 'shift', (string) $shift->id, [
            'opening_cash' => (float) $shift->opening_cash,
        ], $user->id, $user->name);

        return response()->json(['shift' => $shift->load('user:id,name,role')], 201);
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $shift = Shift::findOrFail($id);
        $validated = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $variance = round((float) $validated['closing_cash'] - (float) $shift->expected_cash, 2);

        $shift->update([
            'closing_cash' => $validated['closing_cash'],
            'variance' => $variance,
            'status' => 'closed',
            'closed_at' => now(),
            'notes' => $validated['notes'] ?? $shift->notes,
        ]);

        $this->audit->log($shift->branch_id, 'shift.close', 'shift', (string) $shift->id, [
            'expected_cash' => (float) $shift->expected_cash,
            'closing_cash' => (float) $validated['closing_cash'],
            'variance' => $variance,
        ], $request->user()?->id, $request->user()?->name ?? 'Cashier');

        return response()->json(['shift' => $shift->fresh('user:id,name,role')]);
    }
}
