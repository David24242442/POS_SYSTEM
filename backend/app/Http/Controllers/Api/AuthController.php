<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditChainService $audit
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('branch')->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Account is deactivated. Contact your ERP administrator.'], 403);
        }

        $token = $user->createToken('zyra-erp-pos')->plainTextToken;

        $this->audit->log($user->branch_id ?? 1, 'auth.login', 'user', (string) $user->id, [
            'email' => $user->email,
            'role' => $user->role,
        ], $user->id, $user->name);

        return response()->json([
            'token' => $token,
            'user' => $user,
            'branch' => $user->branch,
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:160'],
            'first_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:160', 'unique:mysql_client.users,email'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'referral_code' => ['nullable', 'string', 'max:40'],
            'role' => ['nullable', 'in:owner,manager,cashier,inventory,accountant'],
        ]);

        // Join an existing branch if referral_code matches an existing branch code, else create one
        $branch = null;
        if (! empty($validated['referral_code'])) {
            $branch = Branch::where('code', strtoupper(trim($validated['referral_code'])))->first();
        }

        if (! $branch) {
            $nextNumber = Branch::count() + 1;
            $code = sprintf('BR-%03d', $nextNumber);
            while (Branch::where('code', $code)->exists()) {
                $code = 'BR-'.strtoupper(Str::random(4));
            }

            $branch = Branch::create([
                'code' => $code,
                'name' => $validated['business_name'],
                'vertical' => 'retail',
                'currency' => config('pos.currency', 'USD'),
                'tax_rate' => config('pos.tax_rate', 8.5),
                'phone' => $validated['phone'],
                'address' => $validated['landmark'] ?? 'Headquarters',
                'theme_preset' => 'zyra-purple',
                'is_active' => true,
            ]);
        }

        $role = $validated['role'] ?? 'owner';
        $permissions = match ($role) {
            'owner' => ['*'],
            'manager' => ['erp.access', 'pos.sell', 'inventory.manage', 'approvals.review', 'closings.approve', 'reports.read', 'sync.push'],
            default => ['erp.access', 'pos.sell', 'customers.read', 'floor.manage', 'closings.submit'],
        };

        $user = User::create([
            'branch_id' => $branch->id,
            'name' => $validated['first_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'permissions' => $permissions,
            'manager_pin' => in_array($role, ['owner', 'manager'], true) ? Hash::make('1234') : null,
            'is_active' => true,
        ]);

        $user->load('branch');
        $token = $user->createToken('zyra-erp-pos')->plainTextToken;

        $this->audit->log($branch->id, 'auth.register', 'user', (string) $user->id, [
            'business_name' => $branch->name,
            'branch_code' => $branch->code,
            'role' => $user->role,
        ], $user->id, $user->name);

        return response()->json([
            'message' => 'Business account created successfully.',
            'token' => $token,
            'user' => $user,
            'branch' => $branch,
        ], 201);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user() ?? User::first();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->update(['password' => Hash::make($validated['new_password'])]);

        $this->audit->log($user->branch_id ?? 1, 'auth.change_password', 'user', (string) $user->id, [
            'email' => $user->email,
        ], $user->id, $user->name);

        return response()->json(['message' => 'Password updated successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()?->load('branch') ?? User::with('branch')->first();
        $branch = $user?->branch ?? Branch::first();

        return response()->json([
            'user' => $user,
            'branch' => $branch,
            'verticals' => config('pos.verticals'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function verifyManagerPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pin' => ['required', 'string'],
        ]);

        $approver = User::whereIn('role', ['owner', 'manager'])
            ->get()
            ->first(fn (User $u) => $u->manager_pin && Hash::check($validated['pin'], $u->manager_pin));

        if (! $approver) {
            return response()->json(['approved' => false, 'message' => 'Invalid manager approval PIN.'], 403);
        }

        return response()->json([
            'approved' => true,
            'approver' => [
                'id' => $approver->id,
                'name' => $approver->name,
                'role' => $approver->role,
            ],
        ]);
    }

    public function verticals(): JsonResponse
    {
        return response()->json([
            'verticals' => config('pos.verticals'),
        ]);
    }
}
