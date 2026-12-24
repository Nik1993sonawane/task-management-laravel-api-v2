<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Project;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    // Get all tasks
    public function index(Request $request, TaskService $taskService)
    {
        $taskService->markExpiredTasksOverdue();

        $query = Task::with([
            'project:id,name',
            'assignedUser:id,name,email,username',
            'creator:id,name'
        ]);

        // Normal users can only see their assigned tasks
        if ($request->user()->role === 'user') {
            $query->where('assigned_to', $request->user()->id);
        } elseif ($request->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. A valid account role is required.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tasks retrieved successfully',
            'data' => $query->latest()->get(),
        ]);
    }

    // Create and assign task (Admin only)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => [
                'required',
                Rule::in(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL']),
            ],
            'due_date' => 'required|date',
            'assigned_to' => 'required|exists:users,id',
        ]);

        $assignedUser = User::findOrFail($validated['assigned_to']);

        if ($assignedUser->role !== 'user') {
            return response()->json([
                'success' => false,
                'message' => 'Tasks can only be assigned to normal users.',
            ], 422);
        }

        $task = Task::create([
            ...$validated,
            'created_by' => $request->user()->id,
            'status' => 'TODO',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Task created and assigned successfully',
            'data' => $task->load([
                'project:id,name',
                'assignedUser:id,name,email',
                'creator:id,name'
            ]),
        ], 201);
    }

    // Get single task
    public function show(Request $request, string $id)
    {
        $task = Task::with([
            'project:id,name',
            'assignedUser:id,name,email',
            'creator:id,name'
        ])->findOrFail($id);

        if (
            $request->user()->role === 'user' &&
            (int) $task->assigned_to !== (int) $request->user()->id
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. This task is not assigned to you.',
            ], 403);
        }

        if (!in_array($request->user()->role, ['admin', 'user'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. A valid account role is required.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $task,
        ]);
    }

    // Update task status
    public function update(Request $request, string $id, TaskService $taskService)
    {
        $taskService->markExpiredTasksOverdue();
        $task = Task::findOrFail($id);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['TODO', 'IN_PROGRESS', 'DONE', 'CLOSED']),
            ],
        ]);

        $task = $taskService->updateStatus($task, $validated['status'], $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Task status updated successfully',
            'data' => $task,
        ]);
    }

    public function updateDetails(Request $request, string $id)
    {
        $task = Task::findOrFail($id);
        $data = $request->validate([
            'project_id' => 'sometimes|required|exists:projects,id', 'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string', 'priority' => ['sometimes', 'required', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])],
            'due_date' => 'sometimes|required|date', 'assigned_to' => 'sometimes|required|exists:users,id',
        ]);
        if (isset($data['assigned_to']) && User::whereKey($data['assigned_to'])->where('role', '!=', 'user')->exists()) {
            return response()->json(['success' => false, 'message' => 'Tasks can only be assigned to normal users.'], 422);
        }
        $task->update($data);
        return response()->json(['success' => true, 'data' => $task->load(['project:id,name', 'assignedUser:id,name,email', 'creator:id,name'])]);
    }

    // Delete task (Admin only - route protected)
    public function destroy(string $id)
    {
        $task = Task::findOrFail($id);
        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully',
        ]);
    }
}
