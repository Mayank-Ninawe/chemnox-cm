<?php

namespace Webkul\Attendance\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Attendance\Models\AttendanceRecord;
use Webkul\Attendance\Models\LocationTrack;
use Webkul\Attendance\Services\FakeGpsDetector;
use Webkul\Core\Helpers\ActivityLogger;
use Webkul\Notification\Services\NotificationHelper;

class AttendanceController extends Controller
{
    protected $fakeGpsDetector;

    public function __construct(FakeGpsDetector $fakeGpsDetector)
    {
        $this->fakeGpsDetector = $fakeGpsDetector;
    }

    /**
     * Show employee attendance dashboard
     */
    public function index()
    {
        if (! bouncer()->hasPermission('attendance.manage_own')) {
            return redirect()->route('admin.dashboard.index');
        }

        return view('attendance::attendance.dashboard');
    }

    /**
     * Get today's attendance status for logged-in user
     */
    public function getStatus(Request $request)
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        if (! $attendance || ! $attendance->day_start_time) {
            return response()->json([
                'has_started' => false,
                'status' => 'not_started',
            ]);
        }

        // Calculate working hours dynamically
        $workingHours = $this->calculateWorkingHours($attendance);
        $totalBreakMinutes = $this->calculateTotalBreakMinutes($attendance);

        // Get current location (most recent track)
        $currentLocation = LocationTrack::where('user_id', $user->id)
            ->where('attendance_record_id', $attendance->id)
            ->orderBy('tracked_at', 'desc')
            ->first();

        $recentLocations = LocationTrack::where('user_id', $user->id)
            ->where('attendance_record_id', $attendance->id)
            ->orderBy('tracked_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($track) {
                return [
                    'latitude' => $track->latitude,
                    'longitude' => $track->longitude,
                    'address' => $track->address ?? 'Location tracked',
                    'tracked_at' => $track->tracked_at,
                    'is_fake' => $track->is_fake ?? false,
                ];
            });

        return response()->json([
            'has_started' => true,
            'status' => $attendance->status,
            'start_time' => $attendance->day_start_time,
            'total_break_minutes' => $totalBreakMinutes,
            'working_hours' => $workingHours,
            'attendance_id' => $attendance->id,
            'fake_gps_detected' => $attendance->fake_gps_detected ?? false,
            'current_location' => $currentLocation,
            'recent_locations' => $recentLocations,
        ]);
    }

    /**
     * Calculate working hours (excluding breaks)
     */
    private function calculateWorkingHours($attendance)
    {
        if (! $attendance->day_start_time) {
            return 0;
        }

        // If day is completed, use end time, otherwise use current time
        $endTime = $attendance->day_end_time
            ? Carbon::parse($attendance->day_end_time)
            : Carbon::now();

        $startTime = Carbon::parse($attendance->day_start_time);

        // Calculate total minutes worked (including breaks)
        $totalMinutes = $endTime->diffInMinutes($startTime);

        // Subtract break minutes
        $breakMinutes = $this->calculateTotalBreakMinutes($attendance);
        $workedMinutes = max(0, $totalMinutes - $breakMinutes);

        // Convert to hours with 2 decimal places
        return round($workedMinutes / 60, 2);
    }

    /**
     * Calculate total break minutes
     */
    private function calculateTotalBreakMinutes($attendance)
    {
        $breaks = $attendance->breaks ?? [];
        $totalBreakMinutes = 0;

        foreach ($breaks as $break) {
            if (isset($break['started_at']) && isset($break['ended_at']) && $break['ended_at']) {
                $startedAt = Carbon::parse($break['started_at']);
                $endedAt = Carbon::parse($break['ended_at']);
                $totalBreakMinutes += $endedAt->diffInMinutes($startedAt);
            } elseif (isset($break['started_at']) && ! isset($break['ended_at'])) {
                // Current ongoing break
                $startedAt = Carbon::parse($break['started_at']);
                $endedAt = Carbon::now();
                $totalBreakMinutes += $endedAt->diffInMinutes($startedAt);
            }
        }

        return $totalBreakMinutes;
    }

    /**
     * Start the day (Day Start Punch)
     */
    public function startDay(Request $request)
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $today = Carbon::today();

        $existing = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->first();

        if ($existing && $existing->day_start_time) {
            return response()->json(['error' => 'Day already started'], 400);
        }

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $fakeDetection = $this->fakeGpsDetector->detect($request);

        $attendance = AttendanceRecord::updateOrCreate(
            ['user_id' => $user->id, 'attendance_date' => $today],
            [
                'day_start_time' => now(),
                'day_start_location' => [
                    'lat' => $request->latitude,
                    'lng' => $request->longitude,
                ],
                'status' => 'active',
                'fake_gps_detected' => $fakeDetection['is_fake'],
                'fake_gps_reason' => $fakeDetection['reason_text'],
                'total_working_hours' => 0, // Initialize to 0
                'total_break_minutes' => 0, // Initialize to 0
            ]
        );

        LocationTrack::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'tracked_at' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'accuracy' => $request->accuracy,
            'is_fake' => $fakeDetection['is_fake'],
            'fake_detection_reason' => $fakeDetection['reason_text'],
        ]);

        app(ActivityLogger::class)->log(
            $fakeDetection['is_fake'] ? 'day_started_with_fake_gps' : 'day_started',
            $user,
            $attendance,
            ($fakeDetection['is_fake'] ? 'Day started with fake GPS: '.$fakeDetection['reason_text'] : 'Day started')
        );

        if ($fakeDetection['is_fake'] && $user->manager_id) {
            app(NotificationHelper::class)->sendToUser(
                $user->manager_id,
                'Fake GPS Alert',
                "{$user->name} has been detected with fake GPS during day start: {$fakeDetection['reason_text']}",
                [
                    'type' => 'fake_gps',
                    'additional_data' => [
                        'attendance_id' => $attendance->id,
                        'user_id' => $user->id,
                    ],
                ]
            );
        }

        return response()->json([
            'success' => true,
            'attendance_id' => $attendance->id,
            'warning' => $fakeDetection['reason_text'] ?? null,
        ]);
    }

    /**
     * End the day (Day End Punch)
     */
    public function endDay(Request $request)
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->whereNotNull('day_start_time')
            ->first();

        if (! $attendance) {
            return response()->json(['error' => 'Day not started'], 400);
        }

        if ($attendance->day_end_time) {
            return response()->json(['error' => 'Day already ended'], 400);
        }

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        // If currently on break, end the break first
        if ($attendance->status === 'paused') {
            $breaks = $attendance->breaks ?? [];
            if (! empty($breaks)) {
                $lastBreak = &$breaks[count($breaks) - 1];
                if ($lastBreak && isset($lastBreak['started_at']) && ! isset($lastBreak['ended_at'])) {
                    $startedAt = Carbon::parse($lastBreak['started_at']);
                    $endedAt = now();
                    $lastBreak['ended_at'] = $endedAt->toISOString();
                    $breakMinutes = $endedAt->diffInMinutes($startedAt);
                    $attendance->total_break_minutes = ($attendance->total_break_minutes ?? 0) + $breakMinutes;
                    $attendance->breaks = $breaks;
                }
            }
        }

        $fakeDetection = $this->fakeGpsDetector->detect($request);

        // Calculate final working hours
        $endTime = now();
        $startTime = Carbon::parse($attendance->day_start_time);
        $totalMinutes = $endTime->diffInMinutes($startTime);
        $workedMinutes = max(0, $totalMinutes - ($attendance->total_break_minutes ?? 0));
        $totalWorkingHours = round($workedMinutes / 60, 2);

        $attendance->update([
            'day_end_time' => $endTime,
            'day_end_location' => [
                'lat' => $request->latitude,
                'lng' => $request->longitude,
            ],
            'status' => 'completed',
            'total_working_hours' => $totalWorkingHours,
        ]);

        LocationTrack::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'tracked_at' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'is_fake' => $fakeDetection['is_fake'],
            'fake_detection_reason' => $fakeDetection['reason_text'] ?? null,
        ]);

        app(ActivityLogger::class)->log(
            'day_ended',
            $user,
            $attendance,
            "Day ended, worked {$totalWorkingHours} hours"
        );

        return response()->json([
            'success' => true,
            'total_hours' => $totalWorkingHours,
        ]);
    }

    /**
     * Pause break
     */
    public function pauseBreak(Request $request)
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->where('status', 'active')
            ->first();

        if (! $attendance) {
            return response()->json(['error' => 'No active session'], 400);
        }

        $breaks = $attendance->breaks ?? [];
        $breaks[] = [
            'type' => 'pause',
            'started_at' => now()->toISOString(),
            'ended_at' => null,
        ];

        $attendance->update([
            'status' => 'paused',
            'breaks' => $breaks,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Resume from break
     */
    public function resumeBreak(Request $request)
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->where('status', 'paused')
            ->first();

        if (! $attendance) {
            return response()->json(['error' => 'No paused session'], 400);
        }

        $breaks = $attendance->breaks ?? [];
        $lastBreak = &$breaks[count($breaks) - 1];

        if ($lastBreak && isset($lastBreak['type']) && $lastBreak['type'] === 'pause' && ! isset($lastBreak['ended_at'])) {
            $startedAt = Carbon::parse($lastBreak['started_at']);
            $endedAt = now();
            $lastBreak['ended_at'] = $endedAt->toISOString();
            $breakMinutes = $endedAt->diffInMinutes($startedAt);
            $attendance->total_break_minutes = ($attendance->total_break_minutes ?? 0) + $breakMinutes;
        }

        $attendance->update([
            'status' => 'active',
            'breaks' => $breaks,
        ]);

        // Calculate updated working hours
        $workingHours = $this->calculateWorkingHours($attendance);

        return response()->json([
            'success' => true,
            'total_break_minutes' => $attendance->total_break_minutes,
            'working_hours' => $workingHours,
        ]);
    }

    /**
     * Track current location (called periodically)
     */
    public function trackLocation(Request $request)
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $today = Carbon::today();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('attendance_date', $today)
            ->where('status', 'active')
            ->first();

        if (! $attendance) {
            return response()->json(['error' => 'No active session'], 400);
        }

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $fakeDetection = $this->fakeGpsDetector->detect($request);

        // Update working hours periodically
        $workingHours = $this->calculateWorkingHours($attendance);
        $attendance->total_working_hours = $workingHours;
        $attendance->save();

        LocationTrack::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'tracked_at' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'accuracy' => $request->accuracy,
            'is_fake' => $fakeDetection['is_fake'],
            'fake_detection_reason' => $fakeDetection['reason_text'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'working_hours' => $workingHours,
            'warning' => $fakeDetection['reason_text'] ?? null,
        ]);
    }
}
