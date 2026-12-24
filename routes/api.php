<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\TaskController;
use App\Http\Controllers\API\UserController;

// Public Routes
Route::post('/register', [AuthController::class, 'requestRegistration']);
Route::post('/registration-requests', [AuthController::class, 'requestRegistration']);
Route::post('/password-reset-requests', [AuthController::class, 'requestPasswordReset']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // All authenticated users can view projects
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{id}', [ProjectController::class, 'show']);

    // Task viewing and status update
    Route::get('/tasks', [TaskController::class, 'index']);
    Route::get('/tasks/{id}', [TaskController::class, 'show']);
    Route::patch('/tasks/{id}/status', [TaskController::class, 'update']);
    Route::put('/tasks/{id}', [TaskController::class, 'updateDetails'])->middleware('admin');

    // Only Admin can manage projects
    Route::middleware('admin')->group(function () {

        Route::post('/projects', [ProjectController::class, 'store']);
        Route::put('/projects/{id}', [ProjectController::class, 'update']);
        Route::delete('/projects/{id}', [ProjectController::class, 'destroy']);

        // Admin only task management
        Route::post('/tasks', [TaskController::class, 'store']);
        Route::delete('/tasks/{id}', [TaskController::class, 'destroy']);
        Route::apiResource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/registration-requests', [UserController::class, 'registrationRequests']);
        Route::post('/registration-requests/{id}/approve', [UserController::class, 'approveRegistration']);
        Route::get('/password-reset-requests', [UserController::class, 'passwordResetRequests']);
        Route::post('/password-reset-requests/{id}/reset', [UserController::class, 'resetPassword']);

        Route::get('/admin/dashboard', function () {
            return response()->json([
                'success' => true,
                'message' => 'Welcome Admin! Access Granted.',
            ]);
        });
    });
});

Route::middleware('auth:sanctum')->get('/health/database', function () {
    try {
        DB::connection()->select('SELECT 1 AS connection_ok');

        return response()->json([
            'success' => true,
            'database' => config('database.default'),
            'connection' => 'OK',
        ]);
    } catch (\Throwable $e) {
        \Log::error('Database diagnostic failed', [
            'exception' => get_class($e),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Database connection failed',
        ], 503);
    }
});



// Temporary read-only schema diagnostic
Route::middleware(['auth:sanctum', 'throttle:5,1'])->get('/health/schema', function () {
    try {
        $databaseInfo = DB::selectOne("
            SELECT current_database() AS database_name,
                   current_schema() AS current_schema,
                   current_user AS database_user
        ");

        $schemas = DB::select("
            SELECT schema_name
            FROM information_schema.schemata
            WHERE schema_name NOT IN ('pg_catalog', 'information_schema')
            ORDER BY schema_name
        ");

        $tables = DB::select("
            SELECT table_schema, table_name
            FROM information_schema.tables
            WHERE table_type = 'BASE TABLE'
              AND table_schema NOT IN ('pg_catalog', 'information_schema')
            ORDER BY table_schema, table_name
        ");

        return response()->json([
            'success' => true,
            'database' => $databaseInfo->database_name,
            'current_schema' => $databaseInfo->current_schema,
            'database_user' => $databaseInfo->database_user,
            'schemas' => array_map(fn($schema) => $schema->schema_name, $schemas),
            'table_count' => count($tables),
            'tables' => $tables,
        ]);
    } catch (\Throwable $e) {
        \Log::error('Schema diagnostic failed', [
            'exception' => get_class($e),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Schema inspection failed',
        ], 503);
    }
});
