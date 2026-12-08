<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Role-Based Access Control (RBAC) Staff & Permissions controller
 * (inspired by WorkTeam01/SimplePOS Perfil/Permiso & Posnic quick-role till switcher).
 */
class StaffController extends Controller
{
    public const ROLE_PRESETS = [
        'owner' => ['*'],
        'manager' => ['dashboard', 'pos.sell', 'pos.refund', 'inventory.manage', 'purchases.manage', 'transfers.manage', 'customers.manage', 'reports.view', 'sync.manage'],
        'cashier' => ['pos.sell', 'pos.hold', 'floor.manage', 'customers.read'],
        'pharmacist' => ['pos.sell', 'inventory.manage', 'inventory.expiry', 'customers.read'],
        'accountant' => ['dashboard', 'reports.view', 'accounting.manage', 'audit.verify', 'sync.view'],
    ];

    public function __construct(
        private readonly AuditChainService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'staff' => User::with('branch:id,code,name')->orderBy('name')->get(),
            'role_presets' => self::ROLE_PRESETS,
            'modules' => [
                'dashboard', 'pos.sell', 'pos.hold', 'pos.refund',
                'floor.manage', 'inventory.manage', 'inventory.expiry',
                'purchases.manage', 'transfers.manage', 'customers.read',
                'customers.manage', 'accounting.manage', 'reports.view',
                'audit.verify', 'sync.manage', 'settings.manage',
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:mysql_client.users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:owner,manager,cashier,pharmacist,accountant'],
            'branch_id' => ['nullable', 'integer', 'exists:mysql_client.branches,id'],
            'permissions' => ['nullable', 'array'],
            'manager_pin' => ['nullable', 'string', 'min:4', 'max:8'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $branchId = $validated['branch_id'] ?? Branch::firstOrFail()->id;
        $perms = $validated['permissions'] ?? (self::ROLE_PRESETS[$validated['role']] ?? ['pos.sell']);

        $staff = User::create([
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'permissions' => $perms,
            'manager_pin' => ! empty($validated['manager_pin']) ? Hash::make($validated['manager_pin']) : null,
            'commission_rate' => $validated['commission_rate'] ?? 0,
            'is_active' => true,
        ]);

        $this->audit->log($branchId, 'staff.create', 'user', (string) $staff->id, [
            'name' => $staff->name,
            'role' => $staff->role,
        ], $request->user()?->id, $request->user()?->name ?? 'Owner');

        return response()->json(['staff' => $staff->load('branch:id,code,name')], 201);
    }

    public function updatePermissions(Request $request, int $id): JsonResponse
    {
        $staff = User::findOrFail($id);
        $validated = $request->validate([
            'role' => ['sometimes', 'in:owner,manager,cashier,pharmacist,accountant'],
            'permissions' => ['required', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $staff->update($validated);

        $this->audit->log($staff->branch_id, 'staff.update_rbac', 'user', (string) $staff->id, [
            'role' => $staff->role,
            'permissions_count' => count($validated['permissions']),
        ], $request->user()?->id, $request->user()?->name ?? 'Owner');

        return response()->json(['staff' => $staff->fresh('branch:id,code,name')]);
    }
}
