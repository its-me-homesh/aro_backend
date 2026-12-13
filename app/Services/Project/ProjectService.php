<?php

namespace App\Services\Project;

use Illuminate\Support\Facades\Log;
use App\Traits\LogsRelationships;
use App\Traits\FilesTrait;

// Models
use Spatie\Activitylog\Models\Activity;
use App\Models\Project;
use App\Models\User;
use App\Models\Amenity;
use App\Models\ProjectCategoryBed;
use App\Models\ProjectCategoryBedGroup;
use App\Models\ProjectPaymentPlanItem;
use App\Models\ProjectPaymentPlanItemDetail;



use Exception;
class ProjectService
{
    use LogsRelationships;
    use FilesTrait;

    public function getProjectsQuery(User $authUser, $request)
    {
        if ($authUser->hasRole('Super Admin')) {
            $query = Project::query();
        } elseif ($authUser->hasPermissionTo('Projects List')) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            $query = Project::whereIn('created_by_id', $childrensIds);
        } else {
            $query = Project::where('id', 0);
        }
        $query = $query->select('projects.*')->when($request['with'] ?? null, function ($query, $with) {
            // Filter the relations that exist in the Listing model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Project::class, $relation); // Check if the relation exists on the model
            })->toArray();

            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }
    public function update($model, $requestData)
    {
        try {
            $authUser = auth()->user();

            if (isset($requestData['file'])) {
                $file = $requestData['file'];
                $path = 'upload/projects';
                $filename = $file->getClientOriginalName() . uniqid();
                $data = $this->saveImageWithVersions($file, $path, $filename, entitySlug: 'default', thumbnail: true, watermark: null, watermarkPosition: null);
                $requestData['master_plan']= $data['files']['original'];
            }
            
            $model->update($requestData);
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to update project.$message");
        }
    }
    public function getActivityLogsQuery($projectId)
    {
        $project = Project::withTrashed()->find($projectId);

        $paymentPlanIds = $project->paymentPlansWithTrashed->pluck('id')->toArray() ?? [];
        $paymentPlanItemIds = ProjectPaymentPlanItem::withTrashed()->where('project_id', $project->id)->whereIn('project_payment_plan_id', $paymentPlanIds)->pluck('id')->toArray() ?? [];
        $paymentPlanItemDetailIds = ProjectPaymentPlanItemDetail::withTrashed()->where('project_id', $project->id)->whereIn('project_payment_plan_item_id', $paymentPlanItemIds)->pluck('id')->toArray() ?? [];

        $categoryIds = $project->categoriesWithTrashed->pluck('id')->toArray() ?? [];
        $categoryBedIds = ProjectCategoryBed::withTrashed()->where('project_id', $project->id)->whereIn('project_category_id', $categoryIds)->pluck('id')->toArray() ?? [];
        $categoryBedGroupIds = ProjectCategoryBedGroup ::withTrashed()->where('project_id', $project->id)->whereIn('project_category_bed_id', $categoryBedIds)->pluck('id')->toArray() ?? [];

        $query = Activity::where('subject_id', $projectId)->where('subject_type', 'App\Models\Project')
                ->when($paymentPlanIds, function ($q) use ($paymentPlanIds) {
                    $q->orWhere(function ($q) use ($paymentPlanIds) {
                        $q->whereIn('subject_id', $paymentPlanIds)->where('subject_type', 'App\Models\ProjectPaymentPlan');
                    });
                })->when($paymentPlanItemIds, function ($q) use ($paymentPlanItemIds) {
                    $q->orWhere(function ($q) use ($paymentPlanItemIds) {
                        $q->whereIn('subject_id', $paymentPlanItemIds)->where('subject_type', 'App\Models\ProjectPaymentPlanItem');
                    });
                })->when($paymentPlanItemDetailIds, function ($q) use ($paymentPlanItemDetailIds) {
                    $q->orWhere(function ($q) use ($paymentPlanItemDetailIds) {
                        $q->whereIn('subject_id', $paymentPlanItemDetailIds)->where('subject_type', 'App\Models\ProjectPaymentPlanItemDetail');
                    });
                })->when($categoryIds, function ($q) use ($categoryIds) {
                    $q->orWhere(function ($q) use ($categoryIds) {
                        $q->whereIn('subject_id', $categoryIds)->where('subject_type', 'App\Models\ProjectCategory');
                    });
                })->when($categoryBedIds, function ($q) use ($categoryBedIds) {
                    $q->orWhere(function ($q) use ($categoryBedIds) {
                        $q->whereIn('subject_id', $categoryBedIds)->where('subject_type', 'App\Models\ProjectCategoryBed');
                    });
                })->when($categoryBedGroupIds, function ($q) use ($categoryBedGroupIds) {
                    $q->orWhere(function ($q) use ($categoryBedGroupIds) {
                        $q->whereIn('subject_id', $categoryBedGroupIds)->where('subject_type', 'App\Models\ProjectCategoryBedGroup');
                    });
                });
                
        return $query;
    }
}