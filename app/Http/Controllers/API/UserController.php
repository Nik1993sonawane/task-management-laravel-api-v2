<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(['success' => true, 'data' => User::where('role', 'user')->withCount('assignedTasks')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'required|email|max:255|unique:users,email',
            'username' => ['nullable', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password' => 'nullable|string|min:12',
            'department' => 'sometimes|required|string|max:100',
        ]);
        $username = $data['username'] ?? Str::lower(Str::slug($data['name'], '.'));
        if (User::where('username', $username)->exists()) $username .= '.' . Str::lower(Str::random(4));
        $password = $data['password'] ?? Str::password(14, symbols: true);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'username' => $username, 'password' => Hash::make($password), 'role' => 'user', 'department' => $data['department'] ?? 'Engineering', 'status' => 'inactive']);
        $this->displayCredentialsInTerminal($user, $password);
        return response()->json(['success' => true, 'message' => 'User created. Temporary credentials were written to the Laravel terminal.', 'data' => $user->loadCount('assignedTasks'), 'credentials' => ['username' => $username, 'password' => $password], 'delivery' => 'terminal'], 201);
    }

    public function update(Request $request, string $id)
    {
        $user = User::where('role', 'user')->findOrFail($id);
        $data = $request->validate(['name' => 'sometimes|required|string|max:255', 'email' => 'sometimes|required|email|max:255|unique:users,email,' . $user->id, 'department' => 'sometimes|required|string|max:100']);
        $user->update($data);
        return response()->json(['success' => true, 'data' => $user->loadCount('assignedTasks')]);
    }

    public function destroy(string $id)
    {
        User::where('role', 'user')->findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'User deleted.']);
    }

    public function registrationRequests()
    {
        return response()->json(['success' => true, 'data' => \Illuminate\Support\Facades\DB::table('registration_requests')->where('status', 'pending')->orderByDesc('created_at')->get()]);
    }

    public function passwordResetRequests()
    {
        $requests = DB::table('password_reset_requests as reset_requests')
            ->join('users', 'users.email', '=', 'reset_requests.email')
            ->where('reset_requests.status', 'pending')
            ->where('users.role', 'user')
            ->orderByDesc('reset_requests.created_at')
            ->get(['reset_requests.id', 'reset_requests.email', 'reset_requests.created_at', 'users.name', 'users.username']);

        return response()->json(['success' => true, 'data' => $requests]);
    }

    public function resetPassword(string $id)
    {
        $request = DB::table('password_reset_requests')->where('id', $id)->where('status', 'pending')->first();
        if (!$request) return response()->json(['success' => false, 'message' => 'Pending password reset request not found.'], 404);

        $user = User::where('email', $request->email)->where('role', 'user')->first();
        if (!$user) return response()->json(['success' => false, 'message' => 'User account not found.'], 404);

        $password = Str::password(16, symbols: true);
        $user->forceFill(['password' => Hash::make($password)])->save();
        $this->writeCredentialsToTerminal($user, $password, 'Password reset');
        DB::table('password_reset_requests')->where('id', $id)->update(['status' => 'completed', 'updated_at' => now()]);

        return response()->json(['success' => true, 'message' => 'Password reset. New credentials were written to the Laravel terminal.']);
    }

    public function approveRegistration(string $id)
    {
        $request = DB::table('registration_requests')->where('id', $id)->where('status', 'pending')->first();
        if (!$request) return response()->json(['success' => false, 'message' => 'Pending registration request not found.'], 404);
        if (User::where('email', $request->email)->exists()) return response()->json(['success' => false, 'message' => 'An account already exists for this email.'], 409);
        $username = Str::lower(Str::slug($request->name, '.')) ?: 'new.user';
        if (User::where('username', $username)->exists()) $username .= '.' . Str::lower(Str::random(4));
        $password = Str::password(14, symbols: true);
        $user = User::create(['name' => $request->name, 'email' => $request->email, 'username' => $username, 'password' => Hash::make($password), 'role' => 'user', 'department' => 'Engineering', 'status' => 'inactive']);
        DB::table('registration_requests')->where('id', $id)->update(['status' => 'approved', 'updated_at' => now()]);
        $this->writeCredentialsToTerminal($user, $password, 'Registration approved');
        return response()->json(['success' => true, 'message' => 'Account created and credentials were written to the Laravel terminal.', 'data' => $user, 'credentials' => ['username' => $username, 'password' => $password], 'delivery' => 'terminal'], 201);
    }

    private function displayCredentialsInTerminal(User $user, string $password): void
    {
        $this->writeCredentialsToTerminal($user, $password, 'Login credentials generated');
    }

    private function writeCredentialsToTerminal(User $user, string $password, string $title): void
    {
        $output = sprintf(
            "\n[Task Manager] %s\nName: %s\nEmail: %s\nUsername: %s\nTemporary password: %s\n\n",
            $title,
            $user->name,
            $user->email,
            $user->username,
            $password
        );
        if (defined('STDERR')) fwrite(STDERR, $output);
        else error_log($output);
    }
}
