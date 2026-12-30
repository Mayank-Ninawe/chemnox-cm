<x-admin::layouts>
    <x-slot:title>
        Create Task
    </x-slot>

    <div class="flex items-center justify-between gap-4">

        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Create Task
        </p>

    </div>

    <form method="POST"
          action="{{ route('admin.task-management.store') }}">

        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Title
                </label>

                <input type="text"
                       name="title"
                       class="w-full rounded border px-3 py-2">

            </div>

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Description
                </label>

                <textarea name="description"
                          class="w-full rounded border px-3 py-2"></textarea>

            </div>

            <div class="mb-4">

                <label class="mb-1 block font-medium">
                    Assign Employee
                </label>

                <select name="assigned_to"
                        class="w-full rounded border px-3 py-2">

                    @foreach($admins as $admin)

                        <option value="{{ $admin->id }}">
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

                    <option value="shop_visit" @selected(old('category', request('category')) === 'shop_visit')>
                        Shop Visit
                    </option>

                    <option value="order_collection" @selected(old('category', request('category')) === 'order_collection')>
                        Order Collection
                    </option>

                    <option value="payment_followup" @selected(old('category', request('category')) === 'payment_followup')>
                        Payment Follow-up
                    </option>

                    <option value="demo_activity" @selected(old('category', request('category')) === 'demo_activity')>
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

                    <option value="low">
                        Low
                    </option>

                    <option value="medium">
                        Medium
                    </option>

                    <option value="high">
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
                       class="w-full rounded border px-3 py-2">

            </div>

            <button type="submit"
                    class="primary-button">

                Save Task

            </button>

        </div>

    </form>

</x-admin::layouts>
