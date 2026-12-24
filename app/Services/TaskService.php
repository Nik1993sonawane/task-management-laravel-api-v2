<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function markExpiredTasksOverdue(): int
    {
        return Task::query()
            ->whereDate('due_date', '<', now()->toDateString())
            ->whereNotIn('status', ['DONE', 'CLOSED', 'OVERDUE'])
            ->update(['status' => 'OVERDUE', 'updated_at' => now()]);
    }

    public function updateStatus(Task $task, string $status, User $actor): Task
    {
        if (!in_array($actor->role, ['admin', 'user'], true)) {
            throw new AuthorizationException('Access denied. A valid account role is required.');
        }

        if ($actor->role === 'user' && (int) $task->assigned_to !== (int) $actor->id) {
            throw new AuthorizationException('Access denied. This task is not assigned to you.');
        }

        if ($task->status === 'OVERDUE' && $status === 'IN_PROGRESS') {
            throw ValidationException::withMessages([
                'status' => ['Overdue tasks cannot be moved to IN_PROGRESS.'],
            ]);
        }

        if ($status === 'CLOSED') {
            if ($actor->role !== 'admin') {
                throw new AuthorizationException('Only Admin can close tasks.');
            }

            if ($task->status !== 'OVERDUE') {
                throw ValidationException::withMessages([
                    'status' => ['Only OVERDUE tasks can be closed.'],
                ]);
            }
        }

        $task->update(['status' => $status]);

        return $task->fresh(['project:id,name', 'assignedUser:id,name,email,username', 'creator:id,name']) ?? $task;
    }
}
