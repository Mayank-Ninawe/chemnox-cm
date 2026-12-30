<?php

namespace Webkul\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Core\Contracts\ActivityLog as ActivityLogContract;

class ActivityLog extends Model implements ActivityLogContract
{
    protected $table = 'activity_log';

    protected $fillable = [
        'log_type',
        'causer_type',
        'causer_id',
        'subject_type',
        'subject_id',
        'description',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    public function causer()
    {
        return $this->morphTo();
    }

    public function subject()
    {
        return $this->morphTo();
    }
}
