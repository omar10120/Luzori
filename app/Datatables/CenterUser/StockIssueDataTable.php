<?php

namespace App\Datatables\CenterUser;

use App\Models\StockIssue;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class StockIssueDataTable extends DataTable
{
    private string $model = 'StockIssue';
    private string $plural = 'stockissues';

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('action', function ($item) {
                $route = 'center_user.' . $this->plural;
                $id = $item->id;
                $model = $this->model;
                $options = [
                    'row_details' => false,
                    'show_full_page' => true,
                ];

                return view()->make('_partials.center_action_icons', compact('id', 'route', 'options', 'model'))->render();
            })
            ->editColumn('issue_number', function ($row) {
                return '<span class="lz-order-num">' . e($row->issue_number) . '</span>';
            })
            ->editColumn('issue_date', function ($row) {
                return optional($row->issue_date)->format('Y-m-d') ?: '—';
            })
            ->addColumn('issue_type_label', function ($row) {
                return e(__('field.stock_issue_' . $row->issue_type));
            })
            ->addColumn('source_label', function ($row) {
                if ($row->source_type === StockIssue::SOURCE_MAIN_STOCK) {
                    return e(__('field.main_stock'));
                }
                return e($row->branch?->name ?? ('#' . $row->branch_id));
            })
            ->addColumn('products_count', function ($row) {
                return (int) $row->items->count();
            })
            ->addColumn('total_quantity', function ($row) {
                return (int) $row->items->sum('quantity');
            })
            ->editColumn('total_cost', function ($row) {
                return '<span class="lz-cost">' . number_format((float) $row->total_cost, 2) . ' ' . e(get_currency()) . '</span>';
            })
            ->addColumn('created_by_name', function ($row) {
                return e($row->createdBy?->name ?? '—');
            })
            ->editColumn('status', function ($row) {
                $map = [
                    StockIssue::STATUS_DRAFT => ['class' => 'is-ordered', 'label' => __('field.status_draft')],
                    StockIssue::STATUS_POSTED => ['class' => 'is-received', 'label' => __('field.status_posted')],
                    StockIssue::STATUS_REVERSED => ['class' => 'is-reception-receive', 'label' => __('field.status_reversed')],
                ];
                $status = $map[$row->status] ?? $map[StockIssue::STATUS_DRAFT];
                return '<span class="lz-status-badge ' . $status['class'] . '">' . e($status['label']) . '</span>';
            })
            ->rawColumns(['action', 'status', 'issue_number', 'total_cost'])
            ->setRowId('id');
    }

    public function query(StockIssue $model): QueryBuilder
    {
        $query = $model->query()
            ->with(['branch.translation', 'items', 'createdBy', 'worker'])
            ->orderBy('stock_issues.id', 'DESC');

        if ((int) get_user_role() !== 1) {
            $branchId = auth('center_user')->user()?->branch_id;
            if ($branchId) {
                $query->where('source_type', StockIssue::SOURCE_BRANCH)
                    ->where('branch_id', $branchId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($type = request('issue_type')) {
            $query->where('issue_type', $type);
        }
        if ($status = request('status')) {
            $query->where('status', $status);
        }
        if ($source = request('source_type')) {
            $query->where('source_type', $source);
        }
        if ($branchId = request('branch_id')) {
            $query->where('branch_id', (int) $branchId);
        }
        if ($from = request('date_from')) {
            $query->whereDate('issue_date', '>=', $from);
        }
        if ($to = request('date_to')) {
            $query->whereDate('issue_date', '<=', $to);
        }
        if ($productId = request('product_id')) {
            $query->whereHas('items', fn ($q) => $q->where('product_id', (int) $productId));
        }
        if ($workerId = request('worker_id')) {
            $query->where('worker_id', (int) $workerId);
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        $buttonClass = 'btn mx-1 px-3 py-2 btn-sm';

        return $this->builder()
            ->setTableId($this->plural . '-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1)
            ->responsive(false)
            ->dom('
                <"card-header border-bottom p-3 d-flex justify-content-between align-items-center"
                    <"head-label"><"dt-action-buttons"B>
                >
                <"d-flex justify-content-between align-items-center mx-0 row px-1 pt-2"
                    <"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"fr>
                >
                <"table-responsive"t>
                <"d-flex justify-content-between mx-0 row px-1 pt-2"
                    <"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>
                >
            ')
            ->selectStyleSingle()
            ->addAction([
                'printable' => false,
                'exportable' => false,
                'responsivePriority' => 1,
                'className' => 'dt-center lz-actions-col all noVis',
                'title' => __('general.actions'),
            ])
            ->buttons([
                [
                    'extend' => 'colvis',
                    'className' => $buttonClass . ' btn-luzori-beige',
                    'text' => __('general.column_visibility'),
                    'columns' => ':not(.noVis)',
                ],
                [
                    'extend' => 'collection',
                    'text' => __('general.export'),
                    'className' => $buttonClass . ' btn-luzori-muted',
                    'buttons' => ['excel', 'csv', 'pdf', 'print', 'copy'],
                ],
            ])
            ->language($this->getDataTableLanguageUrl())
            ->addTableClass('table table-hover')
            ->parameters([]);
    }

    public function getDataTableLanguageUrl()
    {
        return app()->getLocale() == 'ar'
            ? asset('js/lang/ar_custom.json')
            : 'https://cdn.datatables.net/plug-ins/2.0.7/i18n/en-GB.json';
    }

    public function getColumns(): array
    {
        return [
            Column::make('issue_number')->searchable(true)->title(__('field.issue_number'))->responsivePriority(1)->addClass('dtr-control all'),
            Column::make('issue_date')->searchable(false)->title(__('field.issue_date'))->responsivePriority(2)->addClass('all'),
            Column::computed('issue_type_label')->searchable(false)->orderable(false)->title(__('field.issue_type'))->responsivePriority(2)->addClass('all'),
            Column::computed('source_label')->searchable(false)->orderable(false)->title(__('field.source_location'))->responsivePriority(2)->addClass('all'),
            Column::computed('products_count')->searchable(false)->orderable(false)->title(__('field.products_count'))->responsivePriority(3)->addClass('all'),
            Column::computed('total_quantity')->searchable(false)->orderable(false)->title(__('field.total_ordered'))->responsivePriority(3)->addClass('all'),
            Column::make('total_cost')->searchable(false)->title(__('field.estimated_cost'))->responsivePriority(2)->addClass('all'),
            Column::computed('created_by_name')->searchable(false)->orderable(false)->title(__('field.created'))->responsivePriority(3)->addClass('all'),
            Column::computed('status')->searchable(false)->title(__('field.status'))->responsivePriority(1)->addClass('all'),
        ];
    }

    protected function filename(): string
    {
        return $this->plural . '_' . date('YmdHis');
    }
}
