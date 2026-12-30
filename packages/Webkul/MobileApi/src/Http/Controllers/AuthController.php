<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Webkul\User\Models\Admin;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $admin = Admin::where('email', $request->email)->first();

        if (! $admin || ! Hash::check($request->password, $admin->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (! $admin->status) {
            return response()->json(['message' => 'Account is inactive'], 403);
        }

        $token = $admin->createToken('mobile-api')->plainTextToken;

        $permissions = [];
        if ($admin->role) {
            $permissions = $admin->role->permission_type === 'all'
                ? ['all']
                : ($admin->role->permissions ?? []);
        }

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role?->name ?? 'Employee',
                'role_id' => $admin->role_id,
                'permissions' => $permissions,
            ],
        ]);
    }

    public function logout(): JsonResponse
    {
        Auth::user()->tokens()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(): JsonResponse
    {
        $admin = Auth::user();

        $permissions = [];
        if ($admin->role) {
            $permissions = $admin->role->permission_type === 'all'
                ? ['all']
                : ($admin->role->permissions ?? []);
        }

        return response()->json([
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role?->name ?? 'Employee',
            'role_id' => $admin->role_id,
            'permissions' => $permissions,
        ]);
    }
}
