<x-admin::layouts>
    <x-slot:title>
        Create Product Demo
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Create Product Demo
        </p>

        <a href="{{ route('admin.product-demo.index') }}" class="secondary-button">
            Back
        </a>
    </div>

    <form method="POST" action="{{ route('admin.product-demo.store') }}">
        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">
            @if($errors->any())
                <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-4">
                <label class="mb-1 block font-medium">Demo Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">Demo Details</label>
                <textarea name="description" class="w-full rounded border px-3 py-2" rows="4">{{ old('description') }}</textarea>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">Assign Employee *</label>
                <select name="assigned_to" class="w-full rounded border px-3 py-2" required>
                    @foreach($admins as $admin)
                        <option value="{{ $admin->id }}" @selected(old('assigned_to') == $admin->id)>
                            {{ $admin->name }} ({{ $admin->email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">Priority *</label>
                <select name="priority" class="w-full rounded border px-3 py-2" required>
                    <option value="medium" @selected(old('priority', 'medium') === 'medium')>Medium</option>
                    <option value="low" @selected(old('priority') === 'low')>Low</option>
                    <option value="high" @selected(old('priority') === 'high')>High</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">Demo Deadline</label>
                <input type="datetime-local" name="deadline" value="{{ old('deadline') }}" class="w-full rounded border px-3 py-2">
            </div>

            <button type="submit" class="primary-button">
                Save Product Demo
            </button>
        </div>
    </form>
</x-admin::layouts>
