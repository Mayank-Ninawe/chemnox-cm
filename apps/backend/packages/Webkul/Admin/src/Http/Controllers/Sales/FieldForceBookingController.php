<?php

namespace Webkul\Admin\Http\Controllers\Sales;

use Webkul\Admin\DataGrids\Sales\FieldForceBookingDataGrid;

class FieldForceBookingController
{
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(FieldForceBookingDataGrid::class)->process();
        }

        return view('admin::sales.field-force-bookings.index');
    }
}
