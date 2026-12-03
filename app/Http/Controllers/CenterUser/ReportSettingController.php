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

   
    public function updateOrCreate(ReportSettingRequest $request)
    {
        $can = 'UPDATE_' . Str::upper($this->plural);
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            // return abort(403);
        }

        $data = [
            'id' => 1,
            // Staff Report
            'staff_show_price_percentage' => (int) $request->input('staff_show_price_percentage', 0) === 1 ? 1 : 0,
            'staff_price_percentage' => $request->input('staff_price_percentage', 5),
            'staff_show_total_tips' => (int) $request->input('staff_show_total_tips', 0) === 1 ? 1 : 0,
            'staff_show_tips_percentage' => (int) $request->input('staff_show_tips_percentage', 0) === 1 ? 1 : 0,
            'staff_tips_percentage' => $request->input('staff_tips_percentage', 7.5),
            
            // 👈 Tips Report
            'tips_show_total' => (int) $request->input('tips_show_total', 0) === 1 ? 1 : 0,
            'tips_show_percentage' => (int) $request->input('tips_show_percentage', 0) === 1 ? 1 : 0,
            'tips_percentage' => $request->input('tips_percentage', 7.5),
        ];

        $item = $this->crudService->updateOrCreate($this->model, $data);

        if ($item) {
            return MyHelper::responseJSON('redirect_to_home', Response::HTTP_CREATED, route($this->indexRoute));
        } else {
            return MyHelper::responseJSON(__('admin.an_error_occurred'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}