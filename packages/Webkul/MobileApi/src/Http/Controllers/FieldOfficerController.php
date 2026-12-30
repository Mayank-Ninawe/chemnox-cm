<?php

namespace Webkul\MobileApi\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\Attendance\Models\AttendanceRecord;
use Webkul\Attendance\Models\LocationTrack;
use Webkul\User\Models\Admin;

class FieldOfficerController extends Controller
{
    public function locations(): JsonResponse
    {
        $user = Auth::user();

        $officers = Admin::where('status', 1)
            ->limit(50)
            ->get()
            ->map(function ($officer) {
                $latest = LocationTrack::where('user_id', $officer->id)
                    ->latest('tracked_at')
                    ->first();

                $today = Carbon::today();
                $att = AttendanceRecord::where('user_id', $officer->id)
                    ->where('attendance_date', $today)
                    ->first();

                return [
                    'id' => $officer->id,
                    'name' => $officer->name,
                    'latitude' => $latest?->latitude ? (float) $latest->latitude : null,
                    'longitude' => $latest?->longitude ? (float) $latest->longitude : null,
                    'tracked_at' => $latest?->tracked_at?->toDateTimeString(),
                    'status' => $att?->status ?? 'not_started',
                ];
            });

        return response()->json(['officers' => $officers]);
    }
}
