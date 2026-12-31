<x-admin::layouts>
    <x-slot:title>
        Edit Task
    </x-slot>

    <div class="flex items-center justify-between gap-4">

        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Edit Task
        </p>

    </div>

    <form method="POST"
          action="{{ route('admin.task-management.update', $task->id) }}">

        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Title
                </label>

                <input type="text"
                        value="{{ $task->title }}"
                       name="title"
                       class="w-full rounded border px-3 py-2">

            </div>

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Description
                </label>

                <textarea name="description" value="{{ $task->description }}"
                          class="w-full rounded border px-3 py-2"></textarea>

            </div>

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Assign Employee
                </label>

                <select name="assigned_to"
                        class="w-full rounded border px-3 py-2">

                    @foreach($admins as $admin)

                        <option value="{{ $admin->id }}" value="{{ $task->assigned_to }}" {{ $task->assigned_to == $admin->id ? 'selected' : '' }}>
                            {{ $admin->name }}
                        </option>

                    @endforeach

                </select>

            </div>

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Category
                </label>

                <select name="category"
                        class="w-full rounded border px-3 py-2">

                    <option value="shop_visit" {{ $task->category == 'shop_visit' ? 'selected' : '' }} >
                        Shop Visit
                    </option>

                    <option value="order_collection" {{ $task->category == 'order_collection' ? 'selected' : '' }}>
                        Order Collection
                    </option>

                    <option value="payment_followup" {{ $task->category == 'payment_followup' ? 'selected' : '' }}>
                        Payment Follow-up
                    </option>

                    <option value="demo_activity" {{ $task->category == 'demo_activity' ? 'selected' : '' }}>
                        Demo Activity
                    </option>

                </select>

            </div>

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Priority
                </label>

                <select name="priority"
                        class="w-full rounded border px-3 py-2">

                    <option value="low" {{ $task->priority == 'low' ? 'selected' : '' }}>
                        Low
                    </option>

                    <option value="medium" {{ $task->priority == 'medium' ? 'selected' : '' }}>
                        Medium
                    </option>

                    <option value="high" {{ $task->priority == 'high' ? 'selected' : '' }}>
                        High
                    </option>

                </select>

            </div>

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Deadline
                </label>

                <input type="datetime-local"
                       name="deadline"
                       value="{{ $task->deadline }}"
                       class="w-full rounded border px-3 py-2">

            </div>

            <button type="submit"
                    class="primary-button">

                Save Task

            </button>

        </div>

    </form>

</x-admin::layouts>