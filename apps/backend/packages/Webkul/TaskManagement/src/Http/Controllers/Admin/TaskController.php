<?php

namespace Webkul\TaskManagement\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Webkul\Core\Helpers\ActivityLogger;
use Webkul\Core\Helpers\AdminHierarchyScope;
use Webkul\Notification\Services\NotificationHelper;
use Webkul\TaskManagement\Repositories\TaskRepository;
use Webkul\User\Repositories\AdminRepository;

class TaskController extends Controller
{
    protected $taskRepository;

    protected $adminRepository;

    public function __construct(
        TaskRepository $taskRepository,
        AdminRepository $adminRepository
    ) {
        $this->taskRepository = $taskRepository;

        $this->adminRepository = $adminRepository;
    }

    public function index()
    {
        $visibleIds = app(AdminHierarchyScope::class)->visibleUserIds();

        if (! empty($visibleIds)) {
            $this->taskRepository->scopeQuery(function ($query) use ($visibleIds) {
                return $query->whereIn('assigned_to', $visibleIds);
            });
        }

        $tasks = $this->taskRepository
            ->orderBy('id', 'desc')
            ->get();

        return view(
            'taskmanagement::admin.index',
            compact('tasks')
        );
    }

    public function create()
    {
        $admins = $this->adminRepository->all();

        return view(
            'taskmanagement::admin.create',
            compact('admins')
        );
    }

    public function store()
    {
        $data = request()->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'required|exists:admins,id',
            'category' => 'required|in:shop_visit,order_collection,payment_followup,demo_activity',
            'priority' => 'required|in:low,medium,high',
            'status' => 'sometimes|in:pending,in_progress,completed',
            'deadline' => 'nullable|date',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $data['assigned_by']
            = auth()->guard('admin')->user()->id;

        $task = $this->taskRepository->create($data);

        app(ActivityLogger::class)->log(
            'task_created',
            auth()->guard('admin')->user(),
            $task,
            "Task '{$task->title}' created and assigned to user #{$data['assigned_to']}"
        );

        app(NotificationHelper::class)->sendTaskAssigned(
            $data['assigned_to'],
            $task->id,
            $task->title
        );

        session()->flash(
            'success',
            'Task created successfully'
        );

        return redirect()
            ->route('admin.task-management.index');
    }

    public function edit($id)
    {
        $task = $this->taskRepository->findOrFail($id);

        $admins = $this->adminRepository->all();

        return view(
            'taskmanagement::admin.edit',
            compact('task', 'admins')
        );
    }

    public function update($id)
    {
        $task = $this->taskRepository->findOrFail($id);

        $data = request()->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'required|exists:admins,id',
            'category' => 'required|in:shop_visit,order_collection,payment_followup,demo_activity',
            'priority' => 'required|in:low,medium,high',
            'status' => 'sometimes|in:pending,in_progress,completed',
            'deadline' => 'nullable|date',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $task->update($data);

        app(ActivityLogger::class)->log(
            'task_updated',
            auth()->guard('admin')->user(),
            $task,
            "Task '{$task->title}' updated"
        );

        session()->flash(
            'success',
            'Task updated successfully'
        );

        return redirect()
            ->route('admin.task-management.index');
    }

    public function destroy($id)
    {
        $task = $this->taskRepository->findOrFail($id);

        app(ActivityLogger::class)->log(
            'task_deleted',
            auth()->guard('admin')->user(),
            $task,
            "Task '{$task->title}' deleted"
        );

        $task->delete();

        session()->flash(
            'success',
            'Task deleted successfully'
        );

        return redirect()
            ->route('admin.task-management.index');
    }

    public function updateStatus($id)
    {
        $task = $this->taskRepository->findOrFail($id);

        $data = request()->validate([
            'status' => 'required|in:pending,in_progress,completed',
        ]);

        $task->status = $data['status'];

        if (request('status') == 'in_progress') {

            $task->started_at = now();
        }

        if (request('status') == 'completed') {

            $task->completed_at = now();
        }

        $task->save();

        app(ActivityLogger::class)->log(
            'task_status_changed',
            auth()->guard('admin')->user(),
            $task,
            "Task '{$task->title}' status changed to {$task->status}"
        );

        if ($task->assigned_by && $task->assigned_by != $task->assigned_to) {
            app(NotificationHelper::class)->sendToUser(
                $task->assigned_by,
                'Task Status Updated',
                "Task '{$task->title}' is now {$task->status}.",
                [
                    'type' => 'task_status',
                    'link' => "/admin/task-management/edit/{$task->id}",
                    'additional_data' => ['task_id' => $task->id, 'new_status' => $task->status],
                ]
            );
        }

        session()->flash(
            'success',
            'Task status updated'
        );

        return back();
    }
}
