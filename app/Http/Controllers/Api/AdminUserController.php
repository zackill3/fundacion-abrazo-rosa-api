<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'users' => User::query()
                ->where('role', 'admin')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'role' => 'admin',
            'is_active' => true,
        ]);

        return response()->json(['user' => $user], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless($user->role === 'admin', 404);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:190',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'password' => ['sometimes', 'required', 'confirmed', Password::min(8)],
        ]);

        abort_if(
            $request->user()->is($user) && array_key_exists('is_active', $data) && ! $data['is_active'],
            422,
            'No puedes desactivar tu propia cuenta.'
        );

        if (array_key_exists('email', $data)) {
            $data['email'] = mb_strtolower($data['email']);
        }

        $user->update($data);

        if (array_key_exists('password', $data) || (array_key_exists('is_active', $data) && ! $data['is_active'])) {
            $user->tokens()->delete();
        }

        return response()->json(['user' => $user->fresh()]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($request->user()->is($user), 422, 'No puedes eliminar tu propia cuenta.');
        $user->tokens()->delete();
        $user->delete();

        return response()->json(status: 204);
    }
}
