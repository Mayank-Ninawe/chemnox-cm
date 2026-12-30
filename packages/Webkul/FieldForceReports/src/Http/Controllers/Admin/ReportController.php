<?php

namespace Webkul\FieldForceReports\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Attendance\Models\AttendanceRecord;
use Webkul\Expense\Models\Expense;
use Webkul\PaymentCollection\Models\Payment;
use Webkul\Sales\Models\Order;
use Webkul\ShopManagement\Models\Visit;
use Webkul\TaskManagement\Models\Task;
use Webkul\User\Models\Admin;

class ReportController extends Controller
{
    public function index()
    {
        return view('fieldforcereports::admin.index');
    }

    public function demoReport()
    {
        $totalDemos = Task::where('category', 'demo_activity')->count();
        $completedDemos = Task::where('category', 'demo_activity')->where('status', 'completed')->count();
        $pendingDemos = Task::where('category', 'demo_activity')->where('status', '!=', 'completed')->count();
        $completionRate = $totalDemos > 0 ? round(($completedDemos / $totalDemos) * 100, 1) : 0;

        $byEmployee = Task::selectRaw('assigned_to, COUNT(*) as total, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed')
            ->where('category', 'demo_activity')
            ->groupBy('assigned_to')
            ->with('assignedTo')
            ->get();

        $monthlyTrend = Task::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as total, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed')
            ->where('category', 'demo_activity')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('fieldforcereports::admin.demo-report', compact(
            'totalDemos', 'completedDemos', 'pendingDemos', 'completionRate', 'byEmployee', 'monthlyTrend'
        ));
    }

    public function visitReport(Request $request)
    {
        $totalVisits = Visit::count();
        $uniqueShops = Visit::distinct('shop_id')->count('shop_id');
        $visitsToday = Visit::whereDate('visit_date', Carbon::today())->count();
        $visitsThisMonth = Visit::whereMonth('visit_date', Carbon::now()->month)->count();

        $avgDuration = Visit::whereNotNull('check_out_time')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, check_in_time, check_out_time)) as avg_mins')
            ->value('avg_mins');

        $byEmployee = Visit::selectRaw('user_id, COUNT(*) as total_visits, COUNT(DISTINCT shop_id) as unique_shops')
            ->groupBy('user_id')
            ->with('user')
            ->get();

        $byShop = Visit::selectRaw('shop_id, COUNT(*) as visit_count, COUNT(DISTINCT user_id) as visitors')
            ->groupBy('shop_id')
            ->with('shop')
            ->orderByDesc('visit_count')
            ->limit(20)
            ->get();

        $monthlyTrend = Visit::selectRaw('DATE_FORMAT(visit_date, "%Y-%m") as month, COUNT(*) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('fieldforcereports::admin.visit-report', compact(
            'totalVisits', 'uniqueShops', 'visitsToday', 'visitsThisMonth',
            'avgDuration', 'byEmployee', 'byShop', 'monthlyTrend'
        ));
    }

    public function performanceReport()
    {
        $employees = Admin::all();

        $data = [];
        foreach ($employees as $employee) {
            $tasksCompleted = Task::where('assigned_to', $employee->id)->where('status', 'completed')->count();
            $tasksTotal = Task::where('assigned_to', $employee->id)->count();
            $visitsDone = Visit::where('user_id', $employee->id)->count();
            $totalHours = AttendanceRecord::where('user_id', $employee->id)->sum('total_working_hours');
            $totalBreakMins = AttendanceRecord::where('user_id', $employee->id)->sum('total_break_minutes');
            $expenseTotal = Expense::where('user_id', $employee->id)->sum('amount');
            $expenseApproved = Expense::where('user_id', $employee->id)->where('status', 'approved')->sum('amount');

            $data[] = [
                'employee' => $employee,
                'tasks_completed' => $tasksCompleted,
                'tasks_total' => $tasksTotal,
                'task_completion_rate' => $tasksTotal > 0 ? round(($tasksCompleted / $tasksTotal) * 100, 1) : 0,
                'visits_done' => $visitsDone,
                'total_hours' => round($totalHours, 1),
                'total_break_mins' => $totalBreakMins,
                'expense_total' => $expenseTotal,
                'expense_approved' => $expenseApproved,
            ];
        }

        return view('fieldforcereports::admin.performance-report', compact('data'));
    }

    public function attendanceReport(Request $request)
    {
        $date = $request->get('date', Carbon::today()->toDateString());

        $totalToday = AttendanceRecord::whereDate('attendance_date', $date)->count();
        $activeToday = AttendanceRecord::whereDate('attendance_date', $date)->where('status', 'active')->count();
        $completedToday = AttendanceRecord::whereDate('attendance_date', $date)->where('status', 'completed')->count();
        $fakeGpsToday = AttendanceRecord::whereDate('attendance_date', $date)->where('fake_gps_detected', true)->count();

        $avgHours = AttendanceRecord::whereDate('attendance_date', $date)
            ->selectRaw('AVG(total_working_hours) as avg_hours')
            ->value('avg_hours');

        $byEmployee = AttendanceRecord::whereDate('attendance_date', $date)
            ->with('user')
            ->get();

        $monthlyTrend = AttendanceRecord::selectRaw('DATE_FORMAT(attendance_date, "%Y-%m") as month, COUNT(*) as total, SUM(fake_gps_detected) as fake_gps, AVG(total_working_hours) as avg_hours')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('fieldforcereports::admin.attendance-report', compact(
            'totalToday', 'activeToday', 'completedToday', 'fakeGpsToday',
            'avgHours', 'byEmployee', 'monthlyTrend', 'date'
        ));
    }

    public function expenseReport()
    {
        $totalExpenses = Expense::sum('amount');
        $pendingAmount = Expense::where('status', 'pending')->sum('amount');
        $approvedAmount = Expense::where('status', 'approved')->sum('amount');
        $rejectedAmount = Expense::where('status', 'rejected')->sum('amount');
        $pendingCount = Expense::where('status', 'pending')->count();

        $byCategory = Expense::selectRaw('category, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('category')
            ->get();

        $byEmployee = Expense::selectRaw('user_id, COUNT(*) as count, SUM(amount) as total, SUM(CASE WHEN status = "approved" THEN amount ELSE 0 END) as approved')
            ->groupBy('user_id')
            ->with('user')
            ->get();

        $monthlyTrend = Expense::selectRaw('DATE_FORMAT(expense_date, "%Y-%m") as month, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('fieldforcereports::admin.expense-report', compact(
            'totalExpenses', 'pendingAmount', 'approvedAmount', 'rejectedAmount',
            'pendingCount', 'byCategory', 'byEmployee', 'monthlyTrend'
        ));
    }

    public function orderReport()
    {
        $totalOrders = Order::count();
        $pendingOrders = Order::whereIn('status', ['pending', 'pending_payment'])->count();
        $processingOrders = Order::where('status', 'processing')->count();
        $completedOrders = Order::where('status', 'completed')->count();
        $totalRevenue = Order::sum('base_grand_total');

        $byEmployee = Order::selectRaw('customer_email, COUNT(*) as total, SUM(base_grand_total) as revenue')
            ->groupBy('customer_email')
            ->orderByDesc('revenue')
            ->limit(20)
            ->get();

        $monthlyTrend = Order::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as total, SUM(base_grand_total) as revenue')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('fieldforcereports::admin.order-report', compact(
            'totalOrders', 'pendingOrders', 'processingOrders', 'completedOrders',
            'totalRevenue', 'byEmployee', 'monthlyTrend'
        ));
    }

    public function paymentReport()
    {
        $totalCollected = Payment::sum('amount');
        $todayCollection = Payment::whereDate('payment_date', Carbon::today())->sum('amount');
        $monthCollection = Payment::whereMonth('payment_date', Carbon::now()->month)->sum('amount');
        $totalTransactions = Payment::count();

        $byMode = Payment::selectRaw('payment_mode, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('payment_mode')
            ->get();

        $byCollector = Payment::selectRaw('collected_by, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('collected_by')
            ->with('collector')
            ->get();

        $monthlyTrend = Payment::selectRaw('DATE_FORMAT(payment_date, "%Y-%m") as month, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('fieldforcereports::admin.payment-report', compact(
            'totalCollected', 'todayCollection', 'monthCollection', 'totalTransactions',
            'byMode', 'byCollector', 'monthlyTrend'
        ));
    }

    public function taskReport()
    {
        $totalTasks = Task::count();
        $completedTasks = Task::where('status', 'completed')->count();
        $inProgressTasks = Task::where('status', 'in_progress')->count();
        $pendingTasks = Task::where('status', 'pending')->count();
        $withProof = Task::whereNotNull('proof_image')->count();

        $byCategory = Task::selectRaw('category, COUNT(*) as count, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed')
            ->groupBy('category')
            ->get();

        $byEmployee = Task::selectRaw('assigned_to, COUNT(*) as total, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed')
            ->groupBy('assigned_to')
            ->with('assignedTo')
            ->get();

        $monthlyTrend = Task::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as total, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('fieldforcereports::admin.task-report', compact(
            'totalTasks', 'completedTasks', 'inProgressTasks', 'pendingTasks',
            'withProof', 'byCategory', 'byEmployee', 'monthlyTrend'
        ));
    }

    public function dashboardWidgets()
    {
        $today = Carbon::today();

        $visitsToday = Visit::whereDate('visit_date', $today)->count();
        $tasksCompletedToday = Task::where('status', 'completed')->whereDate('completed_at', $today)->count();
        $activeEmployees = AttendanceRecord::whereDate('attendance_date', $today)->where('status', 'active')->count();
        $pendingApprovals = Expense::where('status', 'pending')->count();
        $pendingOrders = Order::whereIn('status', ['pending', 'pending_payment'])->count();
        $totalCollectionsToday = Payment::whereDate('payment_date', $today)->sum('amount');

        $totalExpensesMonth = Expense::whereMonth('expense_date', $today->month)
            ->whereYear('expense_date', $today->year)
            ->sum('amount');

        return view('fieldforcereports::admin.widgets', compact(
            'visitsToday', 'tasksCompletedToday', 'activeEmployees',
            'pendingApprovals', 'pendingOrders', 'totalCollectionsToday', 'totalExpensesMonth'
        ));
    }

    public function productPlanningReport()
    {
        $totalTasks = Task::count();
        $tasksByCategory = Task::selectRaw('category, COUNT(*) as count')
            ->groupBy('category')->get();

        return view('fieldforcereports::admin.product-planning-report', compact('totalTasks', 'tasksByCategory'));
    }

    public function farmerVisitList()
    {
        $visits = Visit::with(['shop', 'user'])
            ->orderBy('visit_date', 'desc')
            ->limit(100)
            ->get();

        return view('fieldforcereports::admin.farmer-visit-list', compact('visits'));
    }

    public function targetVsAchievement()
    {
        $employees = Admin::all();
        $data = [];

        foreach ($employees as $employee) {
            $tasksAssigned = Task::where('assigned_to', $employee->id)->count();
            $tasksCompleted = Task::where('assigned_to', $employee->id)->where('status', 'completed')->count();
            $visitsDone = Visit::where('user_id', $employee->id)->count();

            $data[] = [
                'name' => $employee->name,
                'tasks_assigned' => $tasksAssigned,
                'tasks_completed' => $tasksCompleted,
                'completion_rate' => $tasksAssigned > 0 ? round(($tasksCompleted / $tasksAssigned) * 100, 1) : 0,
                'visits_done' => $visitsDone,
            ];
        }

        return view('fieldforcereports::admin.target-vs-achievement', compact('data'));
    }

    public function topProductsReport()
    {
        $topProducts = \DB::table('order_items')
            ->selectRaw('product_id, name, SUM(qty_ordered) as total_qty, SUM(base_total) as total_revenue')
            ->groupBy('product_id', 'name')
            ->orderByDesc('total_qty')
            ->limit(20)
            ->get();

        return view('fieldforcereports::admin.top-products-report', compact('topProducts'));
    }

    public function regionWiseSales()
    {
        $regionSales = Order::selectRaw('customer_email, COUNT(*) as order_count, SUM(base_grand_total) as total_sales')
            ->groupBy('customer_email')
            ->orderByDesc('total_sales')
            ->limit(50)
            ->get();

        return view('fieldforcereports::admin.region-wise-sales', compact('regionSales'));
    }
}
