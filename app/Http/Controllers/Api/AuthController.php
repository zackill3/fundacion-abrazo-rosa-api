<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'signupCode' => ['required', 'string'],
        ]);

        abort_unless(
            hash_equals((string) config('services.admin_signup_code'), $data['signupCode']),
            403,
            'El código de registro administrativo no es válido.'
        );

        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'role' => 'admin',
            'is_active' => true,
        ]);

        return response()->json($this->authenticationPayload($user), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', mb_strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if (! $user->is_active || $user->role !== 'admin') {
            return response()->json(['message' => 'La cuenta no tiene acceso administrativo.'], 403);
        }

        $user->tokens()->delete();

        return response()->json($this->authenticationPayload($user));
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,'.$user->id],
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
        ]);

        return response()->json(['user' => $user->fresh()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    private function authenticationPayload(User $user): array
    {
        return [
            'token' => $user->createToken('angular-admin')->plainTextToken,
            'user' => $user,
        ];
    }
}
