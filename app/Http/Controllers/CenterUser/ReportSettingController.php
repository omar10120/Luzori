<?php

namespace App\Http\Controllers\CenterUser;

use App\Helpers\MyHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\CenterUser\ReportSettingRequest; // 👈 Add this import
use App\Models\ReportSetting;
use App\Services\CRUDService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class ReportSettingController extends Controller
{
    private CRUDService $crudService;
    private $model = 'ReportSetting';
    private $plural = 'report_settings';
    private $indexRoute;
    private $updateOrCreateRoute;

    public function __construct(CRUDService $crudService)
    {
        $this->crudService = $crudService;
        $this->indexRoute = 'center_user.' . $this->plural . '.index';
        $this->updateOrCreateRoute = 'center_user.' . $this->plural . '.updateOrCreate';
    }

    public function index(Request $request)
    {
        $can = 'VIEW_' . Str::upper($this->plural);
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            // return abort(403);
        }

        $menu = __('locale.settings');
        $menu_link = route('center_user.mainsettings.index');

        $item = $this->crudService->find($this->model, 1, [], 0);
        
        if (!$item) {
            $item = new ReportSetting();
        }

        $title = __('locale.reports_settings') ?? 'Reports Settings';
        $requestUrl = route($this->updateOrCreateRoute, ['id' => 1]);

        $view = 'CenterUser.SubViews.' . $this->model . '.index';
        return view($view, compact('item', 'requestUrl', 'title', 'menu', 'menu_link'));
    }

    // 👈 Change Request to ReportSettingRequest
    public function updateOrCreate(ReportSettingRequest $request) 
    {
        $can = 'UPDATE_' . Str::upper($this->plural);
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            // return abort(403);
        }

        // Get validated data
        $data = $request->validated();
        
        // Force the ID to 1 (since this is a single-row settings table)
        $data['id'] = 1;

        $item = $this->crudService->updateOrCreate($this->model, $data);

        if ($item) {
            return MyHelper::responseJSON('redirect_to_home', Response::HTTP_CREATED, route($this->indexRoute));
        } else {
            return MyHelper::responseJSON(__('admin.an_error_occurred'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}