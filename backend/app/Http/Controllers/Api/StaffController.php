<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class StaffController extends Controller
{
    public const MODULE_CATALOG = [
        ['key' => 'module.pos', 'label' => 'ADOM POS', 'description' => 'Counter checkout, held orders & receipts'],
        ['key' => 'module.tills', 'label' => 'Tills & Closing', 'description' => 'EOD/EOW/EOM/EOY drawer closing'],
        ['key' => 'module.inventory', 'label' => 'Inventory', 'description' => 'Products, stock counts & variants'],
        ['key' => 'module.sales', 'label' => 'Sales & Invoices', 'description' => 'Invoices, returns & floor tables'],
        ['key' => 'module.approvals', 'label' => 'Approvals', 'description' => 'Manager review & head office sync'],
        ['key' => 'module.purchases', 'label' => 'Purchases', 'description' => 'Suppliers, POs & stock transfers'],
        ['key' => 'module.customers', 'label' => 'Customers', 'description' => 'Profiles, wallets & credit'],
        ['key' => 'module.hr', 'label' => 'HR & Users', 'description' => 'Staff accounts, roles & shifts'],
        ['key' => 'module.finance', 'label' => 'Finance', 'description' => 'Expenses & accounting ledger'],
        ['key' => 'module.reports', 'label' => 'Reports', 'description' => 'Analytics, PDFs & activity log'],
        ['key' => 'module.sync', 'label' => 'Head Office Sync', 'description' => 'Pull & push branch updates'],
        ['key' => 'module.settings', 'label' => 'Settings', 'description' => 'Theme, receipts & store setup'],
    ];

    public const ROLE_PRESETS = [
        'owner' => ['*'],
        'manager' => [
            'module.pos', 'module.tills', 'module.inventory', 'module.sales',
            'module.approvals', 'module.purchases', 'module.customers',
            'module.reports', 'module.sync',
        ],
        'cashier' => ['module.pos', 'module.tills', 'module.customers'],
        'inventory' => ['module.inventory', 'module.purchases', 'module.sync'],
        'pharmacist' => ['module.pos', 'module.inventory', 'module.customers'],
        'accountant' => ['module.finance', 'module.reports', 'module.tills', 'module.approvals'],
    ];

    public function __construct(
        private readonly AuditChainService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'staff' => User::with('branch:id,code,name')->orderByDesc('id')->get(),
            'role_presets' => self::ROLE_PRESETS,
            'modules' => self::MODULE_CATALOG,
            'shifts' => [
                ['key' => 'morning', 'label' => 'Morning Shift (07:00 – 15:00)'],
                ['key' => 'afternoon', 'label' => 'Afternoon Shift (15:00 – 23:00)'],
                ['key' => 'full_day', 'label' => 'Full Day / Rotating'],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $hasUsername = Schema::connection('mysql_client')->hasColumn('users', 'username');
        $hasDesignation = Schema::connection('mysql_client')->hasColumn('users', 'designation');
        $hasShift = Schema::connection('mysql_client')->hasColumn('users', 'assigned_shift');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:owner,manager,cashier,inventory,pharmacist,accountant'],
            'designation' => ['required', 'string', 'max:120'],
            'assigned_shift' => ['required', 'in:morning,afternoon,full_day'],
            'branch_id' => ['nullable', 'integer', 'exists:mysql_client.branches,id'],
            'permissions' => ['nullable', 'array'],
            'manager_pin' => ['nullable', 'string', 'min:4', 'max:8'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $branchId = $validated['branch_id'] ?? Branch::firstOrFail()->id;
        $perms = ! empty($validated['permissions'])
            ? array_values(array_unique($validated['permissions']))
            : (self::ROLE_PRESETS[$validated['role']] ?? ['module.pos']);

        $slug = Str::slug($validated['username'] ?: $validated['name'], '');
        if ($slug === '') {
            $slug = 'user'.random_int(100, 999);
        }

        // Auto-generate a unique email if admin left email blank
        $email = trim((string) ($validated['email'] ?? ''));
        if ($email === '') {
            $email = strtolower($slug).'@adomerp.local';
            while (User::where('email', $email)->exists()) {
                $email = strtolower($slug).random_int(10, 999).'@adomerp.local';
            }
        } elseif (User::where('email', $email)->exists()) {
            return response()->json(['message' => 'A user with this email already exists.'], 422);
        }

        $data = [
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'email' => $email,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'permissions' => $perms,
            'manager_pin' => ! empty($validated['manager_pin']) ? Hash::make($validated['manager_pin']) : null,
            'commission_rate' => $validated['commission_rate'] ?? 0,
            'is_active' => true,
        ];

        if ($hasUsername) {
            $candidate = trim((string) ($validated['username'] ?: $slug));
            while (User::where('username', $candidate)->exists()) {
                $candidate .= random_int(10, 99);
            }
            $data['username'] = $candidate;
        }
        if ($hasDesignation) {
            $data['designation'] = trim($validated['designation']);
        }
        if ($hasShift) {
            $data['assigned_shift'] = $validated['assigned_shift'];
        }

        $staff = User::create($data);

        $this->audit->log($branchId, 'staff.create', 'user', (string) $staff->id, [
            'name' => $staff->name,
            'role' => $staff->role,
            'designation' => $validated['designation'],
            'shift' => $validated['assigned_shift'],
            'modules' => $perms,
        ], $request->user()?->id, $request->user()?->name ?? 'Administrator');

        return response()->json([
            'message' => "User \"{$staff->name}\" ({$validated['designation']}) created successfully.",
            'staff' => $staff->load('branch:id,code,name'),
        ], 201);
    }

    public function updatePermissions(Request $request, int $id): JsonResponse
    {
        $staff = User::findOrFail($id);
        $validated = $request->validate([
            'role' => ['sometimes', 'in:owner,manager,cashier,inventory,pharmacist,accountant'],
            'designation' => ['sometimes', 'nullable', 'string', 'max:120'],
            'assigned_shift' => ['sometimes', 'in:morning,afternoon,full_day'],
            'permissions' => ['required', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $staff->update($validated);

        $this->audit->log($staff->branch_id, 'staff.update_permissions', 'user', (string) $staff->id, [
            'role' => $staff->role,
            'designation' => $staff->designation,
            'shift' => $staff->assigned_shift,
            'permissions_count' => count($validated['permissions']),
        ], $request->user()?->id, $request->user()?->name ?? 'Administrator');

        return response()->json([
            'message' => "Updated access and shift for {$staff->name}.",
            'staff' => $staff->fresh('branch:id,code,name'),
        ]);
    }
}
