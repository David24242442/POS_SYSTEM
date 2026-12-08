<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Services\AuditChainService;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(
        private readonly SyncOutboxRecorder $outbox,
        private readonly AuditChainService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Customer::orderBy('name');
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json(['customers' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'membership_tier' => ['nullable', 'in:standard,silver,gold,vip'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $branch = Branch::firstOrFail();

        $customer = Customer::create([
            ...$validated,
            'branch_id' => $branch->id,
            'membership_tier' => $validated['membership_tier'] ?? 'standard',
            'credit_limit' => $validated['credit_limit'] ?? 500,
        ]);

        $this->outbox->record('customer', $customer->sync_uuid, 'upsert', $customer->toArray(), $branch->code);

        return response()->json(['customer' => $customer], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'membership_tier' => ['sometimes', 'in:standard,silver,gold,vip'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $customer->update([...$validated, 'version' => $customer->version + 1]);
        $this->outbox->record('customer', $customer->sync_uuid, 'upsert', $customer->fresh()->toArray());

        return response()->json(['customer' => $customer->fresh()]);
    }

    public function ledger(int $id): JsonResponse
    {
        $customer = Customer::with('ledgerEntries')->findOrFail($id);

        return response()->json([
            'customer' => $customer,
            'entries' => $customer->ledgerEntries,
        ]);
    }

    public function recordPayment(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,card,mobile'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $newBalance = max(0, round((float) $customer->credit_balance - (float) $validated['amount'], 2));
        $customer->update([
            'credit_balance' => $newBalance,
            'version' => $customer->version + 1,
        ]);

        $entry = CustomerLedgerEntry::create([
            'branch_id' => $customer->branch_id,
            'customer_id' => $customer->id,
            'user_id' => $request->user()?->id,
            'entry_type' => 'credit_payment',
            'amount' => -(float) $validated['amount'],
            'balance_after' => $newBalance,
            'payment_method' => $validated['payment_method'],
            'notes' => $validated['notes'] ?? 'Khata credit payment received',
        ]);

        $this->outbox->record('customer', $customer->sync_uuid, 'upsert', $customer->fresh()->toArray());
        $this->audit->log($customer->branch_id, 'customer.khata_payment', 'customer', (string) $customer->id, [
            'amount' => (float) $validated['amount'],
            'balance_after' => $newBalance,
        ], $request->user()?->id, $request->user()?->name ?? 'Cashier');

        return response()->json([
            'customer' => $customer->fresh(),
            'entry' => $entry,
        ]);
    }

    public function topUpWallet(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,card,mobile'],
        ]);

        $newWallet = round((float) $customer->wallet_balance + (float) $validated['amount'], 2);
        $customer->update([
            'wallet_balance' => $newWallet,
            'version' => $customer->version + 1,
        ]);

        $entry = CustomerLedgerEntry::create([
            'branch_id' => $customer->branch_id,
            'customer_id' => $customer->id,
            'user_id' => $request->user()?->id,
            'entry_type' => 'wallet_topup',
            'amount' => (float) $validated['amount'],
            'balance_after' => $newWallet,
            'payment_method' => $validated['payment_method'],
            'notes' => 'Store wallet top-up',
        ]);

        $this->outbox->record('customer', $customer->sync_uuid, 'upsert', $customer->fresh()->toArray());

        return response()->json([
            'customer' => $customer->fresh(),
            'entry' => $entry,
        ]);
    }
}
