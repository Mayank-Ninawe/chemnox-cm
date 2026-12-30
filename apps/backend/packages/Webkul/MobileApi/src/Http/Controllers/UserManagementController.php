<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Webkul\User\Models\Admin;

class UserManagementController extends Controller
{
    /**
     * Display a listing of the users.
     * All authenticated field officers can view team list.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Admin::with(['role:id,name', 'manager:id,name']);

        if ($request->has('search') && ! empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('territory', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name', 'asc')->get()->map(function ($admin) {
            return [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'status' => (bool) $admin->status,
                'territory' => $admin->territory,
                'role_id' => $admin->role_id,
                'role_name' => $admin->role?->name ?? 'N/A',
                'manager_id' => $admin->manager_id,
                'manager_name' => $admin->manager?->name,
                'image_url' => $admin->image_url,
                'created_at' => $admin->created_at?->toIso8601String(),
            ];
        });

        return response()->json(['users' => $users]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): JsonResponse
    {
        if (! $this->canManageUsers($request->user())) {
            return response()->json(['message' => 'Unauthorized to manage users'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email',
            'password' => 'required|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'status' => 'nullable|boolean',
            'territory' => 'nullable|string|max:255',
            'manager_id' => 'nullable|exists:admins,id',
        ]);

        $admin = Admin::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => $request->role_id,
            'status' => $request->status ?? 1,
            'territory' => $request->territory,
            'manager_id' => $request->manager_id,
        ]);

        return response()->json([
            'success' => true,
            'user_id' => $admin->id,
            'message' => 'User created successfully',
        ], 201);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if (! $this->canManageUsers($request->user())) {
            return response()->json(['message' => 'Unauthorized to manage users'], 403);
        }

        $admin = Admin::find($id);
        if (! $admin) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,'.$id,
            'password' => 'nullable|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'status' => 'nullable|boolean',
            'territory' => 'nullable|string|max:255',
            'manager_id' => 'nullable|exists:admins,id',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role_id' => $request->role_id,
            'status' => $request->status ?? $admin->status,
            'territory' => $request->territory,
            'manager_id' => $request->manager_id,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $admin->update($data);

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
        ]);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        if (! $this->canManageUsers($request->user())) {
            return response()->json(['message' => 'Unauthorized to manage users'], 403);
        }

        if ($request->user()->id === $id) {
            return response()->json(['message' => 'Cannot delete your own logged-in account'], 422);
        }

        $admin = Admin::find($id);
        if (! $admin) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Prevent deleting the last administrator
        if ($admin->role?->permission_type === 'all') {
            $adminCount = Admin::whereHas('role', function ($q) {
                $q->where('permission_type', 'all');
            })->count();

            if ($adminCount <= 1) {
                return response()->json(['message' => 'Cannot delete the last administrator'], 422);
            }
        }

        $admin->tokens()->delete();
        $admin->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully',
        ]);
    }

    private function canManageUsers($user): bool
    {
        if (! $user || ! $user->role) {
            return false;
        }

        if ($user->role->permission_type === 'all') {
            return true;
        }

        return $user->hasPermission('settings.users') || $user->hasPermission('settings.users.create') || $user->hasPermission('settings.users.edit');
    }
}
