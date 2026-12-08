<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('branch')->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $token = $user->createToken('zyra-angular-pos')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
            'branch' => $user->branch,
        ]);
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
