<?php

return [
    [
        'key' => 'sales.pending_approval',
        'name' => 'Order Approval',
        'route' => 'admin.order-approval.index',
        'sort' => 8,
    ],
    [
        'key' => 'sales.pending_approval.view',
        'name' => 'View Order Approval',
        'route' => 'admin.order-approval.view',
        'sort' => 1,
    ],
    [
        'key' => 'sales.pending_approval.approve',
        'name' => 'Approve Order',
        'route' => 'admin.order-approval.approve',
        'sort' => 2,
    ],
    [
        'key' => 'sales.pending_approval.reject',
        'name' => 'Reject Order',
        'route' => 'admin.order-approval.reject',
        'sort' => 3,
    ],
];
