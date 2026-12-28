<?php
namespace App\Datatables\Admin;

use App\Enums\DeleteActionEnum;
use App\Models\Center;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class CenterDataTable extends DataTable
{
    private $model = 'Center';
    private $plural = 'centers';

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('primary_image', function ($row) {
                $media = $row->getFirstMedia('PrimaryImage');
                $image = $media
                    ? ($media->hasGeneratedConversion('preview-150') ? $media->getUrl('preview-150') : $media->getUrl())
                    : asset('assets/img/avatars/1.png');
                return '<img src="' . $image . '" width="50px" height="50px" class="rounded-circle shadow-sm">';
            })
            ->editColumn('action', function ($item) {
                $route = 'admin.' . $this->plural;
                $id = $item->id;
                $model = $this->model;
                $options = [
                    'edit' => true,
                    'delete' => true,
                    'permissions' => true,
                    'operation' => DeleteActionEnum::FORCE_DELETE->value,
                    'with_trashed' => 1,
                ];
                // Icon next to Edit/Delete — only when not yet registered on MyFatoorah
                if (!$item->is_supplier) {
                    $options['create_supplier_url'] = route('admin.centers.create-supplier', ['id' => $item->id]);
                }
                if ($item->database) {
                    $options['download_database_url'] = route('admin.centers.download-database', ['id' => $item->id]);
                }
                return view()->make('_partials.actions', compact('id', 'route', 'options', 'model'))->render();
            })
            ->editColumn('status', function ($row) {
                $checked = $row->deleted_at ? '' : 'checked';
                $operation = $row->deleted_at ? DeleteActionEnum::RESTORE_DELETED->value : DeleteActionEnum::SOFT_DELETE->value;
                return '<label class="switch switch-square">
                            <input onChange="changeStatus(\'' . $this->model . '\',\'' . $row->id . '\',\'' . $operation . '\')"
                                type="checkbox" class="switch-input"' . $checked . '>
                            <span class="switch-toggle-slider">
                            <span class="switch-on"></span>
                            <span class="switch-off"></span>
                            </span>
                        </label>';
            })
            ->editColumn('approval_status', function ($row) {
                $statusClasses = [
                    'pending' => 'bg-label-warning',
                    'approve' => 'bg-label-success',
                    'reject' => 'bg-label-danger',
                ];
                $class = $statusClasses[$row->status] ?? 'bg-label-secondary';
                return '<span class="badge ' . $class . '">' . ucfirst($row->status) . '</span>';
            })
            ->editColumn('rate', function ($row) {
                return ucfirst(str_replace('_', ' ', $row->rate ?? '---'));
            })
            ->editColumn('business_type', function ($row) {
                $type = $row->business_type ?? 'salon';
                return __('field.business_type_' . $type);
            })
            ->editColumn('role', function ($row) {
                $role = 'لا يوجد';
                if ($row->relationLoaded('roles') ? $row->roles->isNotEmpty() : $row->roles()->count()) {
                    $role = ($row->relationLoaded('roles') ? $row->roles->first() : $row->roles()->first())?->name;
                }
                return $role;
            })
            ->editColumn('name', function ($row) {
                return \App\Helpers\MyHelper::truncateWithReadMore($row->name ?? '');
            })
            ->addColumn('is_supplier', function ($row) {
                if ($row->is_supplier) {
                    return '<span class="badge bg-label-success">
                                <i class="ti ti-check me-1"></i>#' . ($row->supplier_code ?? '') . '
                            </span>';
                }
                return '<span class="badge bg-label-danger"><i class="ti ti-x me-1"></i>Not Registered</span>';
            })
            ->editColumn('expire_date', function ($row) {
                return $row->expire_date
                    ? \Carbon\Carbon::parse($row->expire_date)->format('Y-m-d')
                    : '---';
            })
            ->rawColumns(['action', 'status', 'name', 'approval_status', 'primary_image', 'is_supplier'], true)
            ->setRowId('id');
    }

    public function query(Center $model): QueryBuilder
    {
        $query = $model->query()->withTrashed()->with(['media'])->orderBy($this->plural . '.id', 'DESC');

        $type = request('business_type');
        if ($type
            && in_array($type, config('business_profiles.types', []), true)
            && \Illuminate\Support\Facades\Schema::connection('central')->hasColumn('centers', 'business_type')) {
            $query->where('business_type', $type);
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        $buttonClass = 'btn mx-1 mx-md-2 px-2 px-md-4 py-1 py-md-2 btn-sm';
        $addRoute = route('admin.' . $this->plural . '.create');

        return $this->builder()
            ->setTableId($this->plural . '-table')
            ->addTableClass('dt-responsive')
            ->columns($this->getColumns())
            ->minifiedAjax('', null, [
                'business_type' => '$("#filter_business_type").val()',
            ])
            ->orderBy(1)
            ->responsive(false)
            ->dom('
                <"card-header border-bottom p-3 d-flex justify-content-between align-items-center"
                    <"head-label"><"dt-action-buttons"B>
                >
                <"d-flex justify-content-between align-items-center mx-0 row"
                    <"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"fr>
                >
                <"table-responsive"t>
                <"d-flex justify-content-between mx-0 row"
                    <"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>
                >
            ')
            ->selectStyleSingle()
            ->addAction(['printable' => false, 'exportable' => false, 'className' => 'dt-center lz-actions-col all noVis', 'title' => __('general.actions')])
            ->buttons([
                [
                    'extend' => 'colvis',
                    'className' => $buttonClass . ' btn-luzori-beige',
                    'text' => __('general.column_visibility'),
                    'columns' => ':not(.noVis)',
                ],
                [
                    'extend' => 'collection',
                    'text' => __('general.export'),  'className' => $buttonClass,
                    'buttons' => [
                        'excel',
                        'csv',
                        'pdf',
                        'print',
                        'copy',
                    ],
                ],
            ])
            ->language($this->getDataTableLanguageUrl())
            
            ->addTableClass('table table-hover')
            ->initComplete('function () {
             $(".dt-action-buttons").append("<a href=' . $addRoute . ' class=\"btn btn-primary btn-sm mx-1 mx-md-2 px-2 px-md-3 py-1 py-md-2\">' . __('general.add_new') . '<i class=\"ti ti-plus\"></i></a>");
            }')
            ->parameters([
                'searchDelay' => 400,
                'pageLength' => 25,
            ]);
    }

    public function getDataTableLanguageUrl()
    {
        return app()->getLocale() == "ar" ?
        asset('js/lang/ar_custom.json') :
        "https://cdn.datatables.net/plug-ins/2.0.7/i18n/en-GB.json";
    }

    public function getColumns(): array
    {
        return [
            // Default visible — ColVis checkmarks match these
            Column::make('id')->title('#')->addClass('all'),
            Column::computed('primary_image')->title(__('field.image'))->addClass('all'),
            Column::make('name')->title(__('field.name'))->addClass('all'),
            Column::make('domain')->title(__('field.domain'))->addClass('all'),
            Column::make('business_type')->title(__('field.business_type'))->addClass('all'),
            Column::make('email')->title(__('field.email'))->addClass('all'),
            Column::make('phone')->title(__('field.phone'))->addClass('all'),
            Column::computed('approval_status')->title(__('field.status'))->addClass('all'),
            Column::computed('status')->title(__('field.active'))->addClass('all'),
            // Hidden by default — enable via Column button (visible=false so ColVis is unchecked)
            Column::make('wallet')->title(__('field.wallet'))->visible(false),
            Column::make('admin_discount')->title(__('field.admin_discount'))->visible(false),
            Column::make('bank_name')->title(__('field.bank_name'))->visible(false),
            Column::make('iban')->title(__('field.iban'))->visible(false),
            Column::make('BankAccountHolderName')->title(__('field.BankAccountHolderName'))->visible(false),
            Column::make('BusinessName')->title(__('field.BusinessName'))->visible(false),
            Column::make('BankAccount')->title(__('field.BankAccount'))->visible(false),
            Column::make('BankId')->title(__('field.BankId'))->visible(false),
            Column::computed('role')->title(__('field.role'))->visible(false),
            Column::computed('is_supplier')->title('Supplier')->visible(false),
            Column::make('rate')->title(__('field.rate'))->visible(false),
            Column::make('expire_date')->title(__('field.expire_date'))->visible(false),
            Column::make('created_at')->title(__('field.created_at'))->visible(false),
        ];
    }

    protected function filename(): string
    {
        return $this->plural . '_' . date('YmdHis');
    }
}
