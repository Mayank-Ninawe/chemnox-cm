<?php

namespace Webkul\TaskManagement\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Webkul\TaskManagement\Database\Factories\TaskFactory;
use Webkul\User\Models\Admin;

class Task extends Model
{
    use HasFactory;

    protected static function newFactory(): TaskFactory
    {
        return TaskFactory::new();
    }

    protected $table = 'tasks';

    protected $casts = [
        'deadline' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'proof_submitted_at' => 'datetime',
    ];

    public function assignedBy()
    {
        return $this->belongsTo(Admin::class, 'assigned_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(Admin::class, 'assigned_to');
    }

    protected $fillable = [
        'title',
        'description',
        'assigned_by',
        'assigned_to',
        'category',
        'priority',
        'status',
        'deadline',
        'latitude',
        'longitude',
        'started_at',
        'completed_at',
        'proof_image',
        'proof_notes',
        'proof_submitted_at',
    ];
}
