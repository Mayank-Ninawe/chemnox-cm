<?php

namespace Webkul\Notification\Console;

use Illuminate\Console\Command;
use Webkul\Expense\Models\Expense;
use Webkul\Notification\Services\NotificationHelper;
use Webkul\TaskManagement\Models\Task;
use Webkul\User\Models\Admin;

class SendReminders extends Command
{
    protected $signature = 'notifications:send-reminders';

    protected $description = 'Send scheduled reminder notifications for pending tasks, expenses, and attendance';

    public function handle(NotificationHelper $notificationHelper)
    {
        $this->remindPendingTasks($notificationHelper);
        $this->remindPendingExpenses($notificationHelper);

        $this->info('Reminders sent successfully.');
    }

    protected function remindPendingTasks(NotificationHelper $notificationHelper): void
    {
        $overdueTasks = Task::whereIn('status', ['pending', 'in_progress'])
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->get();

        foreach ($overdueTasks as $task) {
            $admin = Admin::find($task->assigned_to);
            if ($admin && $admin->manager_id) {
                $notificationHelper->sendToUser(
                    $admin->manager_id,
                    'Overdue Task Reminder',
                    "Task '{$task->title}' assigned to {$admin->name} is overdue (deadline: {$task->deadline->format('Y-m-d')}).",
                    [
                        'type' => 'reminder_task_overdue',
                        'link' => "/admin/task-management/edit/{$task->id}",
                        'additional_data' => ['task_id' => $task->id],
                    ]
                );
            }
        }
    }

    protected function remindPendingExpenses(NotificationHelper $notificationHelper): void
    {
        $pendingCount = Expense::where('status', 'pending')->count();
        if ($pendingCount === 0) {
            return;
        }

        $admins = Admin::whereNotNull('manager_id')->get()->unique('manager_id');
        foreach ($admins as $admin) {
            $notificationHelper->sendToUser(
                $admin->manager_id,
                'Pending Expense Approvals',
                "There are {$pendingCount} expense(s) pending your approval.",
                [
                    'type' => 'reminder_expense_approval',
                    'link' => '/admin/expense',
                ]
            );
        }
    }
}
