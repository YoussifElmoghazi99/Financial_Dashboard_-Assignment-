<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    // ══════════════════════════════════════════
    // GET /api/admin/users
    // List all users
    // ══════════════════════════════════════════
    public function index()
    {
        $users = User::select('id', 'name', 'email', 'role', 'is_active')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($users);
    }

    // ══════════════════════════════════════════
    // POST /api/admin/users
    // Create a new user
    // ══════════════════════════════════════════
    public function store(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:100',
            'email'     => 'required|email|unique:users,email',
            'password'  => 'required|string|min:6|max:18',
            'role'      => 'required|in:viewer,analyst,admin',
            'is_active' => 'sometimes|boolean',
        ]);

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'role'      => $request->role,
            'is_active' => $request->input('is_active', true),
        ]);

        // // Assign Spatie role to match the role column
        // if (Role::where('name', $request->role)->exists()) {
        //     $user->syncRoles([$request->role]);
        // }

        return response()->json(
            $user->only('id', 'name', 'email', 'role', 'is_active'),
            201
        );
    }

    // ══════════════════════════════════════════
    // PUT /api/admin/users/{id}
    // Update an existing user
    // ══════════════════════════════════════════
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name'      => 'sometimes|string|max:100',
            'email'     => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($id)],
            'password'  => 'sometimes|nullable|string|min:6|max:18',
            'role'      => 'sometimes|in:viewer,analyst,admin',
            'is_active' => 'sometimes|boolean',
        ]);

        // Build update payload
        $data = $request->only(['name', 'email', 'role', 'is_active']);

        // Only update password if provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        // // Sync Spatie role if role column changed
        // if ($request->has('role') && Role::where('name', $request->role)->exists()) {
        //     $user->syncRoles([$request->role]);
        // }

        return response()->json(
            $user->fresh()->only('id', 'name', 'email', 'role', 'is_active')
        );
    }

    // ══════════════════════════════════════════
    // DELETE /api/admin/users/{id}
    // Delete a user (cannot delete self)
    // ══════════════════════════════════════════
    public function destroy(Request $request, $id)
    {
        // Prevent admin from deleting themselves
        if ((int) $id === $request->user()->id) {
            return response()->json(
                ['message' => 'You cannot delete your own account.'],
                403
            );
        }

        $user = User::findOrFail($id);
        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }

    // ══════════════════════════════════════════
    // PATCH /api/admin/users/{id}/toggle
    // Toggle user is_active status
    // ══════════════════════════════════════════
    public function toggle(Request $request, $id)
    {
        // Prevent admin from blocking themselves
        if ((int) $id === $request->user()->id) {
            return response()->json(
                ['message' => 'You cannot block your own account.'],
                403
            );
        }

        $user = User::findOrFail($id);
        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'activated' : 'blocked';

        return response()->json([
            'message'   => "User {$status} successfully.",
            'is_active' => $user->is_active,
        ]);
    }
}
