<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function authenticate(string $identifier, string $password, ?string $role = null): User
    {
        $user = User::query()
            ->where('email', strtolower($identifier))
            ->orWhere('username', $identifier)
            ->first();

        if (!$user || !Hash::check($password, $user->password) || ($role && $user->role !== $role)) {
            throw ValidationException::withMessages([
                'identifier' => ['Invalid username/email, password, or account role.'],
            ]);
        }

        $user->forceFill([
            'status' => 'active',
            'last_login_at' => now(),
        ])->save();

        return $user->refresh();
    }
}
