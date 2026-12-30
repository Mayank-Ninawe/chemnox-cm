<?php

namespace Webkul\MobileApi\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\Attendance\Models\AttendanceRecord;
use Webkul\Attendance\Models\LocationTrack;

class AttendanceController extends Controller
{
    public function status(): JsonResponse
    {
        $user = Auth::user();
        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        if (! $attendance || ! $attendance->day_start_time) {
            return response()->json(['has_started' => false, 'status' => 'not_started']);
        }

        $currentLocation = LocationTrack::where('user_id', $user->id)
            ->where('attendance_record_id', $attendance->id)
            ->latest('tracked_at')
            ->first();

        return response()->json([
            'has_started' => true,
            'status' => $attendance->status,
            'started_at' => $attendance->day_start_time,
            'total_break_minutes' => $attendance->total_break_minutes ?? 0,
            'total_hours' => $attendance->totalWorkingHours,
            'attendance_id' => $attendance->id,
            'current_location' => $currentLocation ? [
                'lat' => $currentLocation->latitude,
                'lng' => $currentLocation->longitude,
                'tracked_at' => $currentLocation->tracked_at,
                'is_fake' => $currentLocation->is_fake,
            ] : null,
        ]);
    }

    public function startDay(Request $request): JsonResponse
    {
        $user = Auth::user();

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $today = Carbon::today();

        $existing = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        if ($existing && $existing->day_start_time) {
            return response()->json(['message' => 'Day already started'], 400);
        }

        $attendance = AttendanceRecord::updateOrCreate(
            ['user_id' => $user->id, 'attendance_date' => $today],
            [
                'day_start_time' => now(),
                'day_start_location' => ['lat' => $request->latitude, 'lng' => $request->longitude],
                'status' => 'active',
                'fake_gps_detected' => false,
            ]
        );

        LocationTrack::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'tracked_at' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'accuracy' => $request->accuracy,
        ]);

        return response()->json(['success' => true, 'attendance_id' => $attendance->id]);
    }

    public function endDay(Request $request): JsonResponse
    {
        $user = Auth::user();

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->whereNotNull('day_start_time')
            ->first();

        if (! $attendance) {
            return response()->json(['message' => 'Day not started'], 400);
        }
        if ($attendance->day_end_time) {
            return response()->json(['message' => 'Day already ended'], 400);
        }

        $endTime = now();
        $startTime = Carbon::parse($attendance->day_start_time);
        $totalMinutes = max(0, $endTime->diffInMinutes($startTime));
        $workedMinutes = max(0, $totalMinutes - max(0, $attendance->total_break_minutes ?? 0));

        $attendance->update([
            'day_end_time' => $endTime,
            'day_end_location' => ['lat' => $request->latitude, 'lng' => $request->longitude],
            'status' => 'completed',
            'total_working_hours' => round($workedMinutes / 60, 2),
        ]);

        LocationTrack::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'tracked_at' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        return response()->json(['success' => true, 'total_hours' => $attendance->total_working_hours]);
    }

    public function breakStart(): JsonResponse
    {
        $user = Auth::user();
        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->where('status', 'active')
            ->first();

        if (! $attendance) {
            return response()->json(['message' => 'No active attendance session'], 400);
        }

        $breaks = $attendance->breaks ?? [];
        $breaks[] = [
            'type' => 'pause',
            'started_at' => now()->toDateTimeString(),
            'ended_at' => null,
        ];

        $attendance->update([
            'status' => 'paused',
            'breaks' => $breaks,
        ]);

        return response()->json(['success' => true]);
    }

    public function breakEnd(): JsonResponse
    {
        $user = Auth::user();
        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->where('status', 'paused')
            ->first();

        if (! $attendance) {
            return response()->json(['message' => 'No active break session'], 400);
        }

        $breaks = $attendance->breaks ?? [];
        $lastBreak = &$breaks[count($breaks) - 1];

        if (! $lastBreak || ! empty($lastBreak['ended_at'])) {
            return response()->json(['message' => 'No active break to end'], 400);
        }

        $endedAt = now();
        $lastBreak['ended_at'] = $endedAt->toDateTimeString();

        $startedAt = Carbon::parse($lastBreak['started_at']);
        $breakMinutes = $endedAt->diffInMinutes($startedAt);

        $totalBreakMinutes = ($attendance->total_break_minutes ?? 0) + $breakMinutes;

        $attendance->update([
            'status' => 'active',
            'breaks' => $breaks,
            'total_break_minutes' => $totalBreakMinutes,
        ]);

        return response()->json(['success' => true, 'break_minutes' => $breakMinutes]);
    }

    public function history(): JsonResponse
    {
        $user = Auth::user();

        $records = AttendanceRecord::where('user_id', $user->id)
            ->orderBy('attendance_date', 'desc')
            ->limit(30)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'date' => $r->attendance_date,
                'status' => $r->status,
                'started_at' => $r->day_start_time ? $r->day_start_time->format('H:i') : null,
                'ended_at' => $r->day_end_time ? $r->day_end_time->format('H:i') : null,
                'total_hours' => $r->total_working_hours ?? $r->totalWorkingHours,
                'total_break_minutes' => $r->total_break_minutes ?? 0,
            ]);

        return response()->json(['records' => $records]);
    }

    public function trackLocation(Request $request): JsonResponse
    {
        $user = Auth::user();

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->where('status', 'active')
            ->first();

        if (! $attendance) {
            return response()->json(['message' => 'No active session'], 400);
        }

        LocationTrack::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'tracked_at' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'accuracy' => $request->accuracy,
        ]);

        return response()->json(['success' => true]);
    }
}
