<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // Same message for an unknown email and a wrong password, so the API does not reveal who has an account.
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => [__('messages.auth.failed')]]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => [__('messages.auth.deactivated')]]);
        }

        $minutes = config('sanctum.expiration');
        $token = $user->createToken('api', ['*'], $minutes ? now()->addMinutes((int) $minutes) : null);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
        ]);
    }

    public function me(Request $request, Settings $settings): JsonResponse
    {
        $user = $request->user()->load('employee');

        return response()->json(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'employee_id' => $user->employee?->id,
            'leads_team' => $user->leadsTeam(),
            'currency' => $settings->get('currency'),
        ]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('messages.auth.logged_out')]);
    }
}
