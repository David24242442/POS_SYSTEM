<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dynamic key-value Store & Thermal Printer Settings (inspired by mailmug/laravel-easy-pos).
 */
class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        $branch = Branch::first();
        $branchId = $branch?->id ?? 1;

        return response()->json([
            'branch' => $branch,
            'settings' => Setting::getMap($branchId),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        $branch = Branch::firstOrFail();

        foreach ($validated['settings'] as $key => $value) {
            Setting::updateOrCreate(
                ['branch_id' => $branch->id, 'key' => (string) $key],
                ['value' => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value]
            );
        }

        return response()->json([
            'message' => 'Store & printer settings saved.',
            'settings' => Setting::getMap($branch->id),
        ]);
    }
}
