<?php

namespace Webkul\FieldForceReports\Http\Controllers\Admin;

use Webkul\Core\Helpers\ActivityLogger;
use Webkul\FieldForceReports\DataGrids\Admin\ProductDemoDataGrid;
use Webkul\Notification\Services\NotificationHelper;
use Webkul\TaskManagement\Repositories\TaskRepository;
use Webkul\User\Repositories\AdminRepository;

class ProductDemoController
{
    public function __construct(
        protected TaskRepository $taskRepository,
        protected AdminRepository $adminRepository
    ) {}

    public function index()
    {
        if (request()->ajax()) {
            return datagrid(ProductDemoDataGrid::class)->process();
        }

        return view('fieldforcereports::admin.product-demo.index');
    }

    public function create()
    {
        $admins = $this->adminRepository->all();

        return view('fieldforcereports::admin.product-demo.create', compact('admins'));
    }

    public function store()
    {
        $data = request()->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'required|exists:admins,id',
            'priority' => 'required|in:low,medium,high',
            'deadline' => 'nullable|date',
        ]);

        $data['assigned_by'] = auth()->guard('admin')->user()->id;
        $data['category'] = 'demo_activity';
        $data['status'] = 'pending';

        $task = $this->taskRepository->create($data);

        app(ActivityLogger::class)->log(
            'product_demo_created',
            auth()->guard('admin')->user(),
            $task,
            "Product demo '{$task->title}' created and assigned to user #{$data['assigned_to']}"
        );

        app(NotificationHelper::class)->sendTaskAssigned(
            $data['assigned_to'],
            $task->id,
            $task->title
        );

        session()->flash('success', 'Product demo created successfully');

        return redirect()->route('admin.product-demo.index');
    }
}
