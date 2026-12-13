<?php

namespace App\Services\Project;

use Illuminate\Support\Facades\Log;
use App\Models\Project;
use App\Models\ProjectPaymentPlan;
use App\Models\ProjectPaymentPlanItem;
use App\Models\ProjectPaymentPlanItemDetail;
use App\Traits\FilesTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class ProjectPaymentPlanService
{
    use FilesTrait;
    public function store($data)
    {
        DB::beginTransaction();
        try {

            $project = Project::where('uuid', $data['uuid'])->firstOrFail();
            $paymentPlan = ProjectPaymentPlan::create([
                'name' => $data['name'],
                'project_id' => $project->id,
            ]);

            foreach ($data['items'] as $item) {

                $projectPaymentItem = ProjectPaymentPlanItem::create([
                    'project_id' => $project->id,
                    'project_payment_plan_id' => $paymentPlan->id,
                    'milestone' => $item['milestone'] ?? null,
                    'property_value' => $item['property_value'] ?? null,
                    'payment_date' => $item['payment_date'] ?? null,
                ]);

                if (isset($item['details'])) {
                    foreach ($item['details'] as $detail) {
                        ProjectPaymentPlanItemDetail::create([
                            'project_id' => $project->id,
                            'project_payment_plan_item_id' => $projectPaymentItem->id,
                            'description' => $detail['description'] ?? null,
                            'percentage' => $detail['percentage'] ?? null,
                        ]);
                    }
                }
            }

            DB::commit();
            return $project;
        } catch (Exception $e) {
            DB::rollBack();
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to create project payment plan#.$message");
        }
    }

    public function update($data)
    {
        DB::beginTransaction();
        try {

            $project = Project::where('uuid', $data['uuid'])->firstOrFail();
            $paymentPlan = ProjectPaymentPlan::where('id', $data['id'])->where('project_id', $project->id)->first();
            $paymentPlan->name = $data['name'];
            $paymentPlan->save();
            $existingItemIds = [];
            foreach ($data['items'] as $item) {
                $existingItemDetailIds = [];

                if (isset($item['id']) && !empty($item['id'])) {

                    $projectPaymentItem = ProjectPaymentPlanItem::where('id', $item['id'])
                        ->where('project_id', $project->id)
                        ->where('project_payment_plan_id', $paymentPlan->id)->first();


                    if ($projectPaymentItem) {
                        $projectPaymentItem->milestone = $item['milestone'] ?? null;
                        $projectPaymentItem->property_value = $item['property_value'] ?? null;
                        $projectPaymentItem->payment_date = $item['payment_date'] ?? null;
                        $projectPaymentItem->save();
                    } else {
                        throw new \RuntimeException("ProjectPaymentPlanItem with ID {$item['id']} not found.");
                    }
                } else {
                    $projectPaymentItem = ProjectPaymentPlanItem::create([
                        'project_id' => $project->id,
                        'project_payment_plan_id' => $paymentPlan->id,
                        'milestone' => $item['milestone'] ?? null,
                        'property_value' => $item['property_value'] ?? null,
                        'payment_date' => $item['payment_date'] ?? null,
                    ]);
                }

                if (isset($item['details'])) {
                    foreach ($item['details'] as $detail) {

                        if (isset($detail['id']) && !empty($detail['id'])) {
                            $paymentItemdetail = ProjectPaymentPlanItemDetail::where('id', $detail['id'])
                                ->where('project_id', $project->id)
                                ->where('project_payment_plan_item_id', $projectPaymentItem->id)
                                ->first();
                            if ($paymentItemdetail) {
                                $paymentItemdetail->update([
                                    'description' => $detail['description'] ?? null,
                                    'percentage' => $detail['percentage'] ?? null,
                                ]);
                            } else {
                                throw new \RuntimeException("ProjectPaymentPlanItemDetail with ID {$detail['id']} not found.");
                            }
                        } else {
                            $paymentItemdetail = ProjectPaymentPlanItemDetail::create([
                                'project_id' => $project->id,
                                'project_payment_plan_item_id' => $projectPaymentItem->id,
                                'description' => $detail['description'] ?? null,
                                'percentage' => $detail['percentage'] ?? null,
                            ]);
                        }
                        $existingItemDetailIds[] = $paymentItemdetail->id;
                    }
                    // Delete old groups not included in the request
                    ProjectPaymentPlanItemDetail::where('project_payment_plan_item_id', $projectPaymentItem->id)
                        ->whereNotIn('id', $existingItemDetailIds)
                        ->delete();
                }
                $existingItemIds[] = $projectPaymentItem->id;
            }

            // Delete old groups not included in the request
            $itemsToDelete = ProjectPaymentPlanItem::where('project_payment_plan_id', $paymentPlan->id)
                ->whereNotIn('id', $existingItemIds)
                ->get();
            foreach ($itemsToDelete as $item) {
                $item->delete(); // Now the deleting() event is triggered
            }
            DB::commit();
            return $paymentPlan;
        } catch (Exception $e) {
            DB::rollBack();
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to update project payment plan#.$message");
        }
    }
    public function destroy($data)
    {
        DB::beginTransaction();
        try {
            $project = Project::where('uuid', $data['uuid'])->firstOrFail();

            $projectPaymentPlan = ProjectPaymentPlan::where('project_id', $project->id)
                ->where('id', $data['id'])
                ->firstOrFail();
            $projectPaymentPlanItems = ProjectPaymentPlanItem::where('project_payment_plan_id', $projectPaymentPlan->id)
                ->where('project_id', $project->id)
                ->get();

            foreach ($projectPaymentPlanItems as $projectPaymentPlanItem) {
                $itemsToDelete = ProjectPaymentPlanItemDetail::where('project_payment_plan_item_id', $projectPaymentPlanItem->id)
                    ->where('project_id', $project->id)
                    ->get();
                foreach ($itemsToDelete as $item) {
                    $item->delete();
                }
                $projectPaymentPlanItem->delete();
            }
            $projectPaymentPlan->delete();
            DB::commit();
            return $project;
        } catch (Exception $e) {
            DB::rollBack();
            throw new \RuntimeException("Unable to delete project payment plan. " . $e->getMessage());
        }
    }
    public function storeProjectPaymentPlanItemDetail($data)
    {
        
        try {
            $project = Project::where('uuid', $data['uuid'])->firstOrFail();
            $paymentItem = ProjectPaymentPlanItem::where('id', $data['id'])->where('project_id', $project->id)->first();
            if ($paymentItem) {
                foreach ($data['details'] as $detail) {
                    ProjectPaymentPlanItemDetail::create([
                        'project_id' => $project->id,
                        'project_payment_plan_item_id' => $paymentItem->id,
                        'description' => $detail['description'] ?? null,
                        'percentage' => $detail['percentage'] ?? null,
                    ]);
                }
            } else {
                throw new \RuntimeException("ProjectPaymentPlanItem with ID {$data['id']} not found.");
            }
            return $paymentItem->details;
        } catch (Exception $e) {
            throw new \RuntimeException("Unable to delete project payment plan. " . $e->getMessage());
        }
    }
    public function updateProjectPaymentPlanItemDetail($data)
    {
        DB::beginTransaction();
        try {
            $project = Project::where('uuid', $data['uuid'])->firstOrFail();
            $projectPaymentItem = ProjectPaymentPlanItem::where('id', $data['id'])->where('project_id', $project->id)->first();
            if ($projectPaymentItem) {
                $existingItemDetailIds = [];
                if(isset($data['details'])){
                    foreach ($data['details'] as $detail) {
                        if (isset($detail['id']) && !empty($detail['id'])) {
                            $paymentItemdetail = ProjectPaymentPlanItemDetail::where('id', $detail['id'])
                                ->where('project_id', $project->id)
                                ->where('project_payment_plan_item_id', $projectPaymentItem->id)
                                ->first();
                            if ($paymentItemdetail) {
                                $paymentItemdetail->update([
                                    'description' => $detail['description'] ?? null,
                                    'percentage' => $detail['percentage'] ?? null,
                                ]);
                            } else {
                                throw new \RuntimeException("ProjectPaymentPlanItemDetail with ID {$detail['id']} not found.");
                            }
                        } else {
                            $paymentItemdetail = ProjectPaymentPlanItemDetail::create([
                                'project_id' => $project->id,
                                'project_payment_plan_item_id' => $projectPaymentItem->id,
                                'description' => $detail['description'] ?? null,
                                'percentage' => $detail['percentage'] ?? null,
                            ]);
                        }
                        $existingItemDetailIds[] = $paymentItemdetail->id;
                    }
                }
                
                // Delete old groups not included in the request
                $detailsToDelete=ProjectPaymentPlanItemDetail::where('project_payment_plan_item_id', $projectPaymentItem->id)
                  ->whereNotIn('id', $existingItemDetailIds)
                  ->get();

                foreach ($detailsToDelete as $detail) {
                    $detail->delete();
                }

                DB::commit();
                return $projectPaymentItem->details;
            } else {
                DB::rollBack();
                throw new \RuntimeException("ProjectPaymentPlanItem with ID {$data['id']} not found.");
            }
        } catch (Exception $e) {
            DB::rollBack();
            throw new \RuntimeException("Unable to delete project payment plan. " . $e->getMessage());
        }
    }
    public function deleteProjectPlanItem($data)
    {
        DB::beginTransaction();
        try {
            $project = Project::where('uuid', $data['uuid'])->firstOrFail();

            $projectPaymentPlanItem = ProjectPaymentPlanItem::where('project_id', $project->id)
                ->where('id', $data['id'])
                ->firstOrFail();

            $detailsToDelete = ProjectPaymentPlanItemDetail::where('project_payment_plan_item_id', $projectPaymentPlanItem->id)
                ->where('project_id', $project->id)
                ->get();
            foreach ($detailsToDelete as $detail) {
                    $detail->delete();
            }
            $projectPaymentPlanItem->delete();
            DB::commit();
            return $project;
        } catch (Exception $e) {
            DB::rollBack();
            throw new \RuntimeException("Unable to delete project payment plan item. " . $e->getMessage());
        }
    }
}
