<x-admin::layouts>
    <x-slot:title>
        Field Force Reports
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Field Force Reports
        </p>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('admin.reports.employee.demo') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Product Demo Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Demo activity completion, employee-wise breakdown, monthly trends</p>
        </a>

        <a href="{{ route('admin.reports.employee.visits') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Visit Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Shop visits, frequency, duration, employee-wise performance</p>
        </a>

        <a href="{{ route('admin.reports.employee.performance') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Performance Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Employee-wise tasks, attendance, visits, expenses</p>
        </a>

        <a href="{{ route('admin.reports.employee.attendance') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Attendance Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Daily attendance, working hours, fake GPS alerts</p>
        </a>

        <a href="{{ route('admin.reports.employee.expense') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Expense Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Category-wise expenses, approval funnel, employee-wise</p>
        </a>

        <a href="{{ route('admin.reports.employee.orders') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Order Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Order status, revenue, top customers, monthly trends</p>
        </a>

        <a href="{{ route('admin.reports.employee.payments') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Payment Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Collection totals, payment modes, collector-wise breakdown</p>
        </a>

        <a href="{{ route('admin.reports.employee.tasks') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Task Report</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Task completion, proof submissions, category-wise breakdown</p>
        </a>

        <a href="{{ route('admin.reports.employee.product-planning') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Product Planning</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Task categories and product planning overview</p>
        </a>

        <a href="{{ route('admin.reports.employee.farmer-visits') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Farmer Visit List</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Employee-wise farmer visits with shop details</p>
        </a>

        <a href="{{ route('admin.reports.employee.target-vs-achievement') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Target vs Achievement</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Employee-wise task completion rates and visit counts</p>
        </a>

        <a href="{{ route('admin.reports.employee.top-products') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Top Products</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Best-selling products by quantity and revenue</p>
        </a>

        <a href="{{ route('admin.reports.employee.region-sales') }}" class="rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-900">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Region-wise Sales</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Sales breakdown by customer/region</p>
        </a>
    </div>
</x-admin::layouts>
