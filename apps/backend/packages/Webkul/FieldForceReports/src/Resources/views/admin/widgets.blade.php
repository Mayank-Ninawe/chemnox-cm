<div class="grid grid-cols-4 gap-4">
    <div class="rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 p-4 text-white shadow">
        <p class="text-sm opacity-90">Today's Visits</p>
        <p class="text-3xl font-bold">{{ $visitsToday }}</p>
    </div>
    <div class="rounded-lg bg-gradient-to-r from-green-500 to-green-600 p-4 text-white shadow">
        <p class="text-sm opacity-90">Tasks Completed Today</p>
        <p class="text-3xl font-bold">{{ $tasksCompletedToday }}</p>
    </div>
    <div class="rounded-lg bg-gradient-to-r from-purple-500 to-purple-600 p-4 text-white shadow">
        <p class="text-sm opacity-90">Active Employees</p>
        <p class="text-3xl font-bold">{{ $activeEmployees }}</p>
    </div>
    <div class="rounded-lg bg-gradient-to-r from-orange-500 to-orange-600 p-4 text-white shadow">
        <p class="text-sm opacity-90">Pending Approvals</p>
        <p class="text-3xl font-bold">{{ $pendingApprovals }}</p>
    </div>
    <div class="rounded-lg bg-gradient-to-r from-red-500 to-red-600 p-4 text-white shadow">
        <p class="text-sm opacity-90">Pending Orders</p>
        <p class="text-3xl font-bold">{{ $pendingOrders }}</p>
    </div>
    <div class="rounded-lg bg-gradient-to-r from-teal-500 to-teal-600 p-4 text-white shadow">
        <p class="text-sm opacity-90">Today's Collection</p>
        <p class="text-3xl font-bold">₹{{ number_format($totalCollectionsToday, 0) }}</p>
    </div>
    <div class="rounded-lg bg-gradient-to-r from-indigo-500 to-indigo-600 p-4 text-white shadow">
        <p class="text-sm opacity-90">Month Expenses</p>
        <p class="text-3xl font-bold">₹{{ number_format($totalExpensesMonth, 0) }}</p>
    </div>
</div>
