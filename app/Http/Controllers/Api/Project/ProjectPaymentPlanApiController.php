<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Service
use App\Services\Project\ProjectPaymentPlanService;

// Requests
use App\Http\Requests\Project\PaymentPlan\StoreProjectPaymentPlanRequest;
use App\Http\Requests\Project\PaymentPlan\UpdateProjectPaymentPlanRequest;
use App\Http\Requests\Project\PaymentPlan\DeleteProjectPaymentPlanRequest;
use App\Http\Requests\Project\PaymentPlan\DeleteProjectPaymentPlanItemRequest;
use App\Http\Requests\Project\PaymentPlan\DeleteProjectPaymentPlanItemDetailRequest;
use App\Http\Requests\Project\PaymentPlan\StoreProjectPaymentPlanItemDetail;
use App\Http\Requests\Project\PaymentPlan\UpdateProjectPaymentPlanItemDetail;

// Resources
use App\Http\Resources\Project\ProjectViewResource;
use App\Http\Resources\Project\ProjectPaymentPlanResource;
use App\Http\Resources\Project\ProjectPaymentPlanItemDetailResource;

// Models
use App\Models\Project;
use App\Models\ProjectPaymentPlanItemDetail;

class ProjectPaymentPlanApiController extends Controller
{
    protected $service;

    public function __construct(
        ProjectPaymentPlanService $service
    ) {
        $this->service = $service;
    }

    public function store(StoreProjectPaymentPlanRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->service->store($requestData);
            return $this->sendDataResponse($data, 'Project Payments added successfully', status: Response::HTTP_CREATED);

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function update(UpdateProjectPaymentPlanRequest $request)
    {
        try{
            $requestData = $request->validated();
            
            $paymentPlan = $this->service->update($requestData);
            $data = ProjectPaymentPlanResource::make($paymentPlan);
            return $this->sendDataResponse($data,'Success', 'Project Paymentupdated successfully');

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function destroy(DeleteProjectPaymentPlanRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->service->destroy($requestData);
            return $this->sendSuccessResponse(message:'Project Payment Plan delete successfully');

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function addProjectPaymentPlanItemDetail(StoreProjectPaymentPlanItemDetail $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->service->storeProjectPaymentPlanItemDetail($requestData);
            return $this->sendDataResponse(ProjectPaymentPlanItemDetailResource::collection($data), 'Project Payment Plan Item Details added successfully', status: Response::HTTP_CREATED);

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function updateProjectPaymentPlanItemDetail(UpdateProjectPaymentPlanItemDetail $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->service->updateProjectPaymentPlanItemDetail($requestData);
            return $this->sendDataResponse(ProjectPaymentPlanItemDetailResource::collection($data), 'Project Payment Plan Item Details update successfully');

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function deleteProjectPaymentPlanItem(DeleteProjectPaymentPlanItemRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->service->deleteProjectPlanItem($requestData);
            return $this->sendSuccessResponse(message:'Project Payment Plan Item delete successfully');

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function deleteProjectPaymentPlanItemDetail(DeleteProjectPaymentPlanItemDetailRequest $request)
    {
        try{
            $requestData = $request->validated();
            $project = Project::where('uuid', $requestData['uuid'])->firstOrFail();
            $detail = ProjectPaymentPlanItemDetail::where('project_id', $project->id)
                ->where('id', $requestData['id'])
                ->firstOrFail();

            $detail->delete();
            return $this->sendSuccessResponse(message:'Project Payments Plan Item Detail delete successfully');

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
