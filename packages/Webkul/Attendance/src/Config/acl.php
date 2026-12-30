<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Attendance
    |--------------------------------------------------------------------------
    */

    [
        'key' => 'attendance',
        'name' => 'Attendance',
        'route' => 'admin.attendance.index',
        'sort' => 1,
    ],

    [
        'key' => 'attendance.view_live',
        'name' => 'Attendance & Location',
        'route' => 'admin.attendance.index',
        'sort' => 1,
    ],

    [
        'key' => 'attendance.manage_own',
        'name' => 'Manage Own Attendance',
        'route' => 'admin.attendance.dashboard',
        'sort' => 2,
    ],

    [
        'key' => 'attendance.view_history',
        'name' => 'View Attendance History',
        'route' => 'admin.attendance.dashboard',
        'sort' => 3,
    ],

    [
        'key' => 'attendance.view_alerts',
        'name' => 'View GPS Alerts',
        'route' => 'admin.attendance.alerts',
        'sort' => 4,
    ],

];
