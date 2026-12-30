<x-admin::layouts>
    <x-slot:title>
        Add Shop / Dealer
    </x-slot>

    <div class="flex items-center justify-between gap-4">
        <p class="py-3 text-xl font-bold text-gray-800 dark:text-white">
            Add Shop / Dealer
        </p>
    </div>

    <form method="POST" action="{{ route('admin.shop-management.shop.store') }}">
        @csrf

        <div class="mt-3 rounded bg-white p-4 dark:bg-gray-900">
            <div class="mb-4">
                <label class="mb-1 block font-medium">Shop Name</label>
                <input type="text" name="name" class="w-full rounded border px-3 py-2" required>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">Mobile</label>
                <input type="text" name="mobile" class="w-full rounded border px-3 py-2">
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">Address</label>
                <textarea name="address" class="w-full rounded border px-3 py-2" rows="3"></textarea>
            </div>

            <div class="mb-4">
                <label class="mb-1 block font-medium">Status</label>
                <select name="status" class="w-full rounded border px-3 py-2">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <button type="submit" class="primary-button">
                Save Shop
            </button>
        </div>
    </form>
</x-admin::layouts>
