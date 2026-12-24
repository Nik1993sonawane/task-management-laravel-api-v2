<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    protected $fillable = [
        'project_id',
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'assigned_to',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    // Task belongs to Project
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // Task assigned to User
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // Task created by Admin
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}