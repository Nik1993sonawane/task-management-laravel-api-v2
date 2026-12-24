<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    // User Registration
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'user',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    // User Login
    public function login(Request $request, AuthService $authService)
    {
        $credentials = $request->validate([
            'identifier' => 'required|string|max:255',
            'password' => 'required|string',
            'role' => 'sometimes|required|in:admin,user',
        ]);

        $user = $authService->authenticate(
            $credentials['identifier'],
            $credentials['password'],
            $credentials['role'] ?? null,
        );

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
        ]);
    }

    // User Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ]);
    }

    // Get Logged-in User
    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    }

    public function requestRegistration(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255']);
        if (User::where('email', $data['email'])->exists()) {
            return response()->json(['success' => false, 'message' => 'An account already exists for this email. Contact the administrator.'], 409);
        }
        DB::table('registration_requests')->updateOrInsert(
            ['email' => strtolower($data['email'])],
            ['name' => $data['name'], 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]
        );
        return response()->json(['success' => true, 'message' => 'Registration request sent to the administrator.'], 202);
    }

    public function requestPasswordReset(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        $user = User::where('email', strtolower($data['email']))->where('role', 'user')->first();

        // Keep the response generic to avoid disclosing which emails have accounts.
        if ($user) {
            DB::table('password_reset_requests')->updateOrInsert(
                ['email' => strtolower($user->email), 'status' => 'pending'],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        return response()->json(['success' => true, 'message' => 'If the account exists, the administrator has been notified.'], 202);
    }
}
