<x-admin::layouts>
    <x-slot:title>
        Task Management
        </x-slot>

        <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">

            <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
                Task Management
            </p>

            <a href="{{ route('admin.task-management.create') }}"
                class="primary-button">
                Create Task
            </a>

        </div>

        <div class="relative mt-4">

            <div class="rounded bg-white p-4 shadow dark:bg-gray-900">

                <table class="w-full">

                    <thead>

                        <tr class="border-b dark:border-gray-700">

                            <th class="p-3 text-left dark:text-white">
                                ID
                            </th>

                            <th class="p-3 text-left dark:text-white">
                                Title
                            </th>

                            <th class="p-3 text-left dark:text-white">
                                Priority
                            </th>

                            <th class="p-3 text-left dark:text-white">
                                Status
                            </th>

                            <th class="p-3 text-left dark:text-white">
                                Deadline
                            </th>

                            <th class="p-3 text-left dark:text-white">
                                Actions
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach($tasks as $task)

                        <tr class="border-b dark:border-gray-700">

                            <td class="p-3 dark:text-gray-300">
                                {{ $task->id }}
                            </td>

                            <td class="p-3 dark:text-gray-300">
                                {{ $task->title }}
                            </td>

                            <td class="p-3">

                                <span class="rounded bg-gray-200 px-2 py-1 text-xs dark:bg-gray-700 dark:text-white">

                                    {{ ucfirst($task->priority) }}

                                </span>

                            </td>

                            <td class="p-3">

                                <form method="POST"
                                    action="{{ route('admin.task-management.status', $task->id) }}">

                                    @csrf

                                    <select name="status"
                                        onchange="this.form.submit()"
                                        class="rounded border px-2 py-1 dark:bg-gray-800 dark:text-white">

                                        <option value="pending"
                                            {{ $task->status == 'pending' ? 'selected' : '' }}>

                                            Pending

                                        </option>

                                        <option value="in_progress"
                                            {{ $task->status == 'in_progress' ? 'selected' : '' }}>

                                            In Progress

                                        </option>

                                        <option value="completed"
                                            {{ $task->status == 'completed' ? 'selected' : '' }}>

                                            Completed

                                        </option>

                                    </select>

                                </form>

                            </td>

                            <td class="p-3 dark:text-gray-300">
                                {{ $task->deadline }}
                            </td>

                            <td class="p-3">

                                <div class="flex gap-2">

                                    <a href="{{ route('admin.task-management.edit', $task->id) }}"
                                        class="rounded bg-blue-500 px-3 py-1 text-white">

                                        Edit

                                    </a>

                                    <form method="POST"
                                        action="{{ route('admin.task-management.delete', $task->id) }}">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="rounded bg-red-500 px-3 py-1 text-white">

                                            Delete

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>

</x-admin::layouts>