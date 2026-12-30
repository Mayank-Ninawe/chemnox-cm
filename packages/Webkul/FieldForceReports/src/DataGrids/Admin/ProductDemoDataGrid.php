<?php

namespace Webkul\FieldForceReports\DataGrids\Admin;

use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class ProductDemoDataGrid extends DataGrid
{
    public function prepareQueryBuilder()
    {
        $queryBuilder = DB::table('tasks')
            ->leftJoin('admins', 'tasks.assigned_to', '=', 'admins.id')
            ->select(
                'tasks.id as id',
                'tasks.title as title',
                'tasks.status as status',
                'tasks.deadline as deadline',
                'tasks.proof_image as proof_image',
                'tasks.proof_notes as proof_notes',
                'tasks.proof_submitted_at as proof_submitted_at',
                'tasks.created_at as created_at',
                DB::raw('CONCAT(admins.name, " (", admins.email, ")") as employee')
            )
            ->where('tasks.category', 'demo_activity');

        $this->addFilter('id', 'tasks.id');
        $this->addFilter('title', 'tasks.title');
        $this->addFilter('status', 'tasks.status');
        $this->addFilter('employee', DB::raw('CONCAT(admins.name, " (", admins.email, ")")'));
        $this->addFilter('deadline', 'tasks.deadline');
        $this->addFilter('created_at', 'tasks.created_at');

        return $queryBuilder;
    }

    public function prepareColumns()
    {
        $this->addColumn([
            'index' => 'id',
            'label' => trans('fieldforcereports::app.product-demo.datagrid.id'),
            'type' => 'integer',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'title',
            'label' => trans('fieldforcereports::app.product-demo.datagrid.title'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'employee',
            'label' => trans('fieldforcereports::app.product-demo.datagrid.employee'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'status',
            'label' => trans('fieldforcereports::app.product-demo.datagrid.status'),
            'type' => 'string',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'closure' => function ($row) {
                $badge = match ($row->status) {
                    'completed' => 'badge-success',
                    'in_progress' => 'badge-warning',
                    'pending' => 'badge-info',
                    default => 'badge-secondary',
                };

                return '<span class="'.$badge.'">'.ucfirst(str_replace('_', ' ', $row->status)).'</span>';
            },
        ]);

        $this->addColumn([
            'index' => 'deadline',
            'label' => trans('fieldforcereports::app.product-demo.datagrid.deadline'),
            'type' => 'datetime',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'datetime_range',
        ]);

        $this->addColumn([
            'index' => 'proof_image',
            'label' => trans('fieldforcereports::app.product-demo.datagrid.proof-image'),
            'type' => 'string',
            'searchable' => false,
            'sortable' => false,
            'filterable' => false,
            'closure' => function ($row) {
                if ($row->proof_image) {
                    return '<a href="'.asset('storage/'.$row->proof_image).'" target="_blank" class="underline text-blue-600">View Proof</a>';
                }

                return '-';
            },
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => trans('fieldforcereports::app.product-demo.datagrid.created-at'),
            'type' => 'datetime',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'datetime_range',
        ]);
    }

    public function prepareActions()
    {
        $this->addAction([
            'icon' => 'icon-view',
            'title' => 'View',
            'method' => 'GET',
            'url' => function ($row) {
                return route('admin.task-management.edit', $row->id);
            },
        ]);
    }
}
