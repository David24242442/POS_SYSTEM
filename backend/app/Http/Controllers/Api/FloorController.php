<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\FloorUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FloorController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'units' => FloorUnit::orderBy('zone')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:24'],
            'name' => ['required', 'string', 'max:64'],
            'zone' => ['nullable', 'string', 'max:48'],
            'capacity' => ['nullable', 'integer', 'min:1'],
        ]);

        $branch = Branch::firstOrFail();

        $unit = FloorUnit::create([
            'branch_id' => $branch->id,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'zone' => $validated['zone'] ?? 'Main Floor',
            'capacity' => $validated['capacity'] ?? 4,
            'status' => 'available',
        ]);

        return response()->json(['unit' => $unit], 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $unit = FloorUnit::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', 'in:available,occupied,reserved,billing,cleaning'],
            'assigned_staff' => ['nullable', 'string', 'max:100'],
            'current_bill' => ['nullable', 'numeric', 'min:0'],
        ]);

        $updates = [
            'status' => $validated['status'],
            'version' => $unit->version + 1,
        ];

        if (array_key_exists('assigned_staff', $validated)) {
            $updates['assigned_staff'] = $validated['assigned_staff'];
        }
        if (array_key_exists('current_bill', $validated)) {
            $updates['current_bill'] = $validated['current_bill'];
        }

        if ($validated['status'] === 'occupied' && ! $unit->occupied_since) {
            $updates['occupied_since'] = now();
        } elseif ($validated['status'] === 'available') {
            $updates['occupied_since'] = null;
            $updates['current_bill'] = 0;
        }

        $unit->update($updates);

        return response()->json(['unit' => $unit->fresh()]);
    }
}
