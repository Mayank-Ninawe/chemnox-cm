<?php

namespace Webkul\Core\Helpers;

use Webkul\User\Models\Admin;

class AdminHierarchyScope
{
    public function visibleUserIds(): array
    {
        $user = auth()->guard('admin')->user();

        if (! $user) {
            return [];
        }

        if ($user->role && $user->role->permission_type === 'all') {
            return [];
        }

        $ids = [$user->id];

        $subordinates = Admin::where('manager_id', $user->id)->pluck('id')->toArray();

        return array_merge($ids, $subordinates);
    }

    public function isFullAccess(): bool
    {
        $user = auth()->guard('admin')->user();

        return $user && $user->role && $user->role->permission_type === 'all';
    }

    public function applyToQuery($query, string $column = 'user_id'): void
    {
        $ids = $this->visibleUserIds();

        if (! empty($ids)) {
            $query->whereIn($column, $ids);
        }
    }
}
