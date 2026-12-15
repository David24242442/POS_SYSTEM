<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\SmsBroadcast;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsBroadcastController extends Controller
{
    public function index(): JsonResponse
    {
        $campaigns = SmsBroadcast::latest('id')->limit(50)->get();
        $counts = [
            'all' => Customer::whereNotNull('phone')->where('phone', '!=', '')->count(),
            'vip' => Customer::where('membership_tier', 'vip')->whereNotNull('phone')->count(),
            'gold' => Customer::whereIn('membership_tier', ['gold', 'vip'])->whereNotNull('phone')->count(),
            'credit_due' => Customer::where('credit_balance', '>', 0)->whereNotNull('phone')->count(),
        ];

        return response()->json([
            'campaigns' => $campaigns,
            'audience_counts' => $counts,
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'audience' => ['required', 'in:all,vip,gold,credit_due'],
            'message' => ['required', 'string', 'max:480'],
        ]);

        $query = Customer::whereNotNull('phone')->where('phone', '!=', '');
        if ($validated['audience'] === 'vip') {
            $query->where('membership_tier', 'vip');
        } elseif ($validated['audience'] === 'gold') {
            $query->whereIn('membership_tier', ['gold', 'vip']);
        } elseif ($validated['audience'] === 'credit_due') {
            $query->where('credit_balance', '>', 0);
        }

        $recipientCount = $query->count();
        $branch = Branch::first();
        $actor = $request->user() ?? ($request->header('X-Adom-User-Id') ? User::find((int) $request->header('X-Adom-User-Id')) : User::first());

        $campaign = SmsBroadcast::create([
            'branch_id' => $branch?->id ?? 1,
            'user_id' => $actor?->id,
            'sent_by_name' => $actor?->name ?? 'Branch Staff',
            'audience' => $validated['audience'],
            'message' => trim($validated['message']),
            'recipient_count' => $recipientCount,
            'status' => 'sent',
            'provider' => 'Signature SMS Gateway',
        ]);

        return response()->json([
            'message' => "SMS broadcast queued for {$recipientCount} customer(s).",
            'campaign' => $campaign,
        ], 201);
    }
}
