<?php

namespace Webkul\ShopManagement\Repositories;

use Webkul\Core\Eloquent\Repository;

class VisitRepository extends Repository
{
    public function model(): string
    {
        return 'Webkul\\ShopManagement\\Models\\Visit';
    }
}
