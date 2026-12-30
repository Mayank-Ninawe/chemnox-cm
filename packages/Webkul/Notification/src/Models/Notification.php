<?php

namespace Webkul\Notification\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Notification\Contracts\Notification as NotificationContract;
use Webkul\Sales\Models\OrderProxy;
use Webkul\User\Models\Admin;

class Notification extends Model implements NotificationContract
{
    protected $fillable = [
        'type',
        'read',
        'order_id',
        'title',
        'message',
        'link',
        'notifiable_id',
        'notifiable_type',
        'sender_id',
        'additional_data',
    ];

    protected $casts = [
        'read' => 'boolean',
        'additional_data' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(OrderProxy::modelClass());
    }

    public function notifiable()
    {
        return $this->morphTo();
    }

    public function sender()
    {
        return $this->belongsTo(Admin::class, 'sender_id');
    }
}
