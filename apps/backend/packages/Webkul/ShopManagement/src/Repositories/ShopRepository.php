<?php

namespace Webkul\ShopManagement\Repositories;

use Webkul\Core\Eloquent\Repository;

class ShopRepository extends Repository
{
    public function model(): string
    {
        return 'Webkul\\ShopManagement\\Models\\Shop';
    }
}
