<?php
namespace App\Http\Controllers\Api\Dashboard;
use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
Class DashboardApiController extends Controller
{
    public function __construct(protected DashboardService $dashboardService)
    {
    }

    public function index(Request $request)
    {
        try {
            $authUser = auth()->user();
            $entityId = null;
            if($authUser->hasRole('Super Admin')){
                if($request->filled('entity')){
                    $entityId = Entity::where('slug', $request->entity)->where('active', true)->first()->id;
                }
            }else{
                if(!$request->filled('entity')){
                    return $this->sendException(
                        title: trans('errors.Unauthorized'),
                        message: "You don't have permission to fetching the listing",
                        status: 403
                    );
                }
                $entityId = Entity::where('slug', $request->entity)->where('active', true)->firstOrFail()->id;
            }
            $data = $this->dashboardService->getData($request, $entityId);
            return $this->sendDataResponse($data, 'Data Retrieved Successfully', 'Dashboard Report', 200);
        }catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
