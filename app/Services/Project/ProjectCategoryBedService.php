<?php

namespace App\Services\Project;

use App\Models\Project;
use App\Models\Entity;
use App\Models\ProjectCategory;
use App\Models\ProjectCategoryBed;
use App\Models\Setting;
use App\Models\ProjectCategoryBedGroup;
use Illuminate\Support\Facades\Log;
use App\Traits\FilesTrait;
use Illuminate\Support\Str;
use Exception;


class ProjectCategoryBedService
{
    use FilesTrait;

    public function store($data)
    {
        try {
            $project = Project::where('uuid', $data['uuid'])->firstOrFail();
            $categoryId = $data['category_id'];
            $projectCategory = ProjectCategory::firstOrNew([
                'project_id' => $project->id,
                'category_id' => $categoryId,
            ]);
            $projectCategory->save();
            if (isset($data['bed_id'])) {
                $bedRecord = ProjectCategoryBed::firstOrNew([
                    'project_id' => $project->id,
                    'project_category_id' => $projectCategory->id,
                    'bed_id' => $data['bed_id'],
                ]);
                $bedRecord->save();

                foreach ($data['items'] as $item) {
                    
                    ProjectCategoryBedGroup::create([
                        'project_id' => $project->id,
                        'project_category_bed_id' => $bedRecord->id,
                        'type' => $item['type'],
                        'area' => $item['area'] ?? null,
                        'price' => $item['price'] ?? null,
                        'floor_plan' => $item['floor_plan'] ?? null,
                    ]);
                }
            }
            return $projectCategory;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }
    public function update($data)
    {
        try {
            $project = Project::where('uuid', $data['uuid'])->firstOrFail();
            $categoryId = $data['category_id'];
            $projectCategory = ProjectCategory::find($data['id']);
            $projectCategory->category_id = $categoryId;
            $projectCategory->save();

            if (isset($data['bed_id'])) {
                $bedRecord = ProjectCategoryBed::updateOrCreate([
                    'project_id' => $project->id,
                    'project_category_id' => $projectCategory->id,
                    'bed_id' => $data['bed_id'],
                ]);
                $bedRecord->save();

                if (!empty($data['items'])) {
                    $existingGroupIds = [];
    
                    foreach ($data['items'] as $item) {
                        if (!empty($item['id'])) {
                            // Update existing
                            $group = ProjectCategoryBedGroup::updateOrCreate(
                                [
                                    'id' => $item['id'],
                                    'project_id' => $project->id,
                                    'project_category_bed_id' => $bedRecord->id,
                                ],
                                [
                                    'type' => $item['type'],
                                    'area' => $item['area'] ?? null,
                                    'price' => $item['price'] ?? null,
                                    'floor_plan' => $item['floor_plan'] ?? null,
                                ]
                            );
                        } else {
                            // Create new
                            $group = ProjectCategoryBedGroup::create([
                                'project_id' => $project->id,
                                'project_category_bed_id' => $bedRecord->id,
                                'type' => $item['type'],
                                'area' => $item['area'] ?? null,
                                'price' => $item['price'] ?? null,
                                'floor_plan' => $item['floor_plan'] ?? null,
                            ]);
                        }
                    
                        $existingGroupIds[] = $group->id;
                    }
    
                    // Delete old groups not included in the request
                    $groupsToDelete = ProjectCategoryBedGroup::where('project_category_bed_id', $bedRecord->id)
                        ->whereNotIn('id', $existingGroupIds)
                        ->get();
                    foreach($groupsToDelete as $group){
                        $group->delete();
                    }
                } else {
                    // If no items, delete all groups
                    $groupsToDelete = ProjectCategoryBedGroup::where('project_category_bed_id', $bedRecord->id)->get();

                    foreach($groupsToDelete as $group){
                        $group->delete();
                    }
                }
            }
            return $projectCategory;
        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to update the project category#.$message");
        }
    }
}
