<?php

namespace Webkul\ProductTraceability\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\ProductTraceability\Models\ProductBatch;

class ProductBatchRepository extends Repository
{
    public function model()
    {
        return ProductBatch::class;
    }

    public function findByGtin($gtin)
    {
        return $this->where('gtin', $gtin)->orderBy('id', 'desc')->get();
    }

    public function findByGtinBatchSerial($gtin, $batchNo, $serialNo = null)
    {
        $query = $this->where('gtin', $gtin)->where('batch_no', $batchNo);

        if ($serialNo) {
            $query->where('serial_no', $serialNo);
        }

        return $query->first();
    }
}
