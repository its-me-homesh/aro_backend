<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Requests\Project\StoreProjectCategoryBed;
use App\Services\Project\ProjectCategoryBedService;
use App\Http\Resources\Project\ProjectViewResource;
use App\Http\Requests\Project\Category\StoreProjectCategoryRequest;
use App\Http\Requests\Project\Category\UpdateProjectCategoryRequest;
use App\Http\Requests\Project\Category\DeleteProjectCategoryBedGroupRequest;
use App\Http\Requests\Project\Category\DeleteProjectCategoryRequest;
use App\Http\Requests\Project\Category\DeleteProjectCategoryBedRequest;

use App\Http\Resources\Project\ProjectCategoryResource;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectCategoryBed;
use App\Models\ProjectCategoryBedGroup;
class ProjectCategoryBedApiController extends Controller
{

    protected $service;

    public function __construct(
        ProjectCategoryBedService $service
    ) {
        $this->service = $service;
    }

    /**
     * Store a newly created resource in storage.
     */

    public function store(StoreProjectCategoryRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $project = Project::where('uuid', $requestData['uuid'])->firstOrFail();
            $projectCategory = $this->service->store($requestData);
            $data = ProjectCategoryResource::make($projectCategory);
            return $this->sendDataResponse($data,'Success', 'Project`s category create successfully', status: Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProjectCategoryRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $project = Project::where('uuid', $requestData['uuid'])->firstOrFail();
            $projectCategory = $this->service->update($requestData);
            $data = ProjectCategoryResource::make($projectCategory);
            return $this->sendDataResponse($data,'Success', 'Project`s category updated successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    public function deleteProjectCategoryBedItem(DeleteProjectCategoryBedGroupRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $project = Project::where('uuid', $requestData['uuid'])->firstOrFail();
            $group = ProjectCategoryBedGroup::where('project_id', $project->id)->where('id', $requestData['id'])->firstOrFail();
            $group->delete();
            return $this->sendSuccessResponse('Success','Project Category deleted successfully');

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function deleteProjectCategory(DeleteProjectCategoryRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $project = Project::where('uuid', $requestData['uuid'])->firstOrFail();
            $projectCategory = ProjectCategory::where('project_id', $project->id)->where('id', $requestData['id'])->firstOrFail();
            $projectCategory->delete();
            return $this->sendSuccessResponse('Success','Project Category deleted successfully');

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function deleteProjectCategoryBed(DeleteProjectCategoryBedRequest $request) {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $project = Project::where('uuid', $requestData['uuid'])->firstOrFail();
            $projectCategory = ProjectCategoryBed::where('project_id', $project->id)->where('project_category_id',$requestData['category_id'])->where('id', $requestData['id'])->firstOrFail();
            $projectCategory->delete();

            $projectCategory = ProjectCategory::where('project_id', $project->id)->where('id',$requestData['category_id'])->first();
            if(count($projectCategory->beds) == 0 ){
               $projectCategories = ProjectCategory::where('project_id', $project->id)->where('id',$requestData['category_id'])->get();
               foreach($projectCategories as $category){
                    $category->delete();
               }
            }
            return $this->sendSuccessResponse('Success','Project Category Bed deleted successfully');

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        } 
    }
}
