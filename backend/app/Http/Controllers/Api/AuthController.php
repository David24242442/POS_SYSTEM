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

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditChainService $audit
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['nullable', 'string'],
            'email' => ['nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim((string) ($validated['username'] ?? $validated['email'] ?? ''));
        if ($identifier === '') {
            return response()->json(['message' => 'Please enter your username or email.'], 422);
        }

        $hasUsernameCol = Schema::connection('mysql_client')->hasColumn('users', 'username');

        $user = User::with('branch')
            ->where(function ($q) use ($identifier, $hasUsernameCol) {
                $q->whereRaw('LOWER(email) = ?', [strtolower($identifier)]);
                if ($hasUsernameCol) {
                    $q->orWhereRaw('LOWER(username) = ?', [strtolower($identifier)]);
                }
            })
            ->first();

        // Ensure default administrator account Davidadom / Davidadom@2424 works seamlessly even on pre-seeded databases
        if (
            ! $user
            && strcasecmp($identifier, 'Davidadom') === 0
            && $validated['password'] === 'Davidadom@2424'
        ) {
            $branch = Branch::first() ?? Branch::create([
                'code' => 'BR-001',
                'name' => 'Signature Flagship Store',
                'vertical' => 'retail',
                'currency' => 'GHS',
                'tax_rate' => 8.5,
                'theme_preset' => 'adom-brand',
                'is_active' => true,
            ]);

            $payload = [
                'branch_id' => $branch->id,
                'name' => 'David Adom',
                'email' => 'davidadom@adomerp.local',
                'password' => Hash::make('Davidadom@2424'),
                'role' => 'owner',
                'permissions' => ['*'],
                'manager_pin' => Hash::make('1234'),
                'is_active' => true,
            ];
            if ($hasUsernameCol) {
                $payload['username'] = 'Davidadom';
            }
            if (Schema::connection('mysql_client')->hasColumn('users', 'designation')) {
                $payload['designation'] = 'Managing Director';
            }
            if (Schema::connection('mysql_client')->hasColumn('users', 'assigned_shift')) {
                $payload['assigned_shift'] = 'full_day';
            }

            $user = User::updateOrCreate(['email' => 'davidadom@adomerp.local'], $payload)->load('branch');
        }

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid username or password.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Account is inactive. Contact your administrator.'], 403);
        }

        $token = $user->createToken('adom-erp-pos')->plainTextToken;

        $this->audit->log($user->branch_id ?? 1, 'auth.login', 'user', (string) $user->id, [
            'username' => $user->username ?? $user->email,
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
            'username' => ['nullable', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:160', 'unique:mysql_client.users,email'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'referral_code' => ['nullable', 'string', 'max:40'],
            'role' => ['nullable', 'in:owner,manager,cashier,inventory,accountant'],
        ]);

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
                'currency' => config('pos.currency', 'GHS'),
                'tax_rate' => config('pos.tax_rate', 8.5),
                'phone' => $validated['phone'],
                'address' => $validated['landmark'] ?? 'Main Office',
                'theme_preset' => 'adom-brand',
                'is_active' => true,
            ]);
        }

        $role = $validated['role'] ?? 'owner';
        $permissions = match ($role) {
            'owner' => ['*'],
            'manager' => ['module.pos', 'module.tills', 'module.inventory', 'module.sales', 'module.approvals', 'module.purchases', 'module.customers', 'module.reports', 'module.sync', 'module.settings'],
            default => ['module.pos', 'module.tills', 'module.customers', 'module.settings'],
        };

        $hasUsernameCol = Schema::connection('mysql_client')->hasColumn('users', 'username');
        $rawUsername = trim((string) ($validated['username'] ?? Str::slug($validated['first_name'], '')));

        $userData = [
            'branch_id' => $branch->id,
            'name' => $validated['first_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'permissions' => $permissions,
            'manager_pin' => in_array($role, ['owner', 'manager'], true) ? Hash::make('1234') : null,
            'is_active' => true,
        ];
        if ($hasUsernameCol && $rawUsername !== '') {
            $candidate = $rawUsername;
            if (User::where('username', $candidate)->exists()) {
                $candidate .= random_int(10, 99);
            }
            $userData['username'] = $candidate;
        }
        if (Schema::connection('mysql_client')->hasColumn('users', 'designation')) {
            $userData['designation'] = $role === 'owner' ? 'Business Owner' : ucfirst($role);
        }
        if (Schema::connection('mysql_client')->hasColumn('users', 'assigned_shift')) {
            $userData['assigned_shift'] = 'full_day';
        }

        $user = User::create($userData)->load('branch');
        $token = $user->createToken('adom-erp-pos')->plainTextToken;

        $this->audit->log($branch->id, 'auth.register', 'user', (string) $user->id, [
            'business_name' => $branch->name,
            'branch_code' => $branch->code,
            'role' => $user->role,
        ], $user->id, $user->name);

        return response()->json([
            'message' => 'Account created successfully.',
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

        $user = $this->resolveActiveUser($request);
        if (! $user) {
            return response()->json(['message' => 'Please sign in first.'], 401);
        }

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->update(['password' => Hash::make($validated['new_password'])]);

        $this->audit->log($user->branch_id ?? 1, 'auth.change_password', 'user', (string) $user->id, [
            'username' => $user->username ?? $user->email,
        ], $user->id, $user->name);

        return response()->json(['message' => 'Password updated successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->resolveActiveUser($request)?->load('branch');
        $branch = $user?->branch ?? Branch::first();

        return response()->json([
            'user' => $user,
            'branch' => $branch,
            'verticals' => config('pos.verticals'),
        ]);
    }

    private function resolveActiveUser(Request $request): ?User
    {
        if ($request->user()) {
            return $request->user();
        }
        $headerId = $request->header('X-Adom-User-Id');
        if ($headerId && is_numeric($headerId)) {
            $found = User::find((int) $headerId);
            if ($found) {
                return $found;
            }
        }
        $headerEmail = trim((string) $request->header('X-Adom-User-Email', ''));
        if ($headerEmail !== '') {
            $found = User::whereRaw('LOWER(email) = ?', [strtolower($headerEmail)])->first();
            if ($found) {
                return $found;
            }
        }

        return User::first();
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out.']);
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
