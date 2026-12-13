<?php

namespace App\Services\Lead;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

// Trait
use App\Traits\LogsRelationships;

// Models
use App\Models\Lead;
use App\Models\Note;
use App\Models\User;
use App\Models\LeadUserHistory;
use App\Models\LeadPreference;
use App\Models\Location;
use App\Models\Event;
use App\Models\Entity;
use App\Models\Status;
use App\Models\LeadStatusHistory;
use Spatie\Activitylog\Models\Activity;

// Resource
use App\Http\Resources\User\UserMiniResource;
use App\Traits\FilesTrait;

use Exception;

class LeadService
{
    use FilesTrait;
    use LogsRelationships;
    /**
     * Get the Leads based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getLeadsQuery(User $authUser, $request, $entityId)
    {
      
        if ($authUser->hasRole('Super Admin')) {
            $query = Lead::when($entityId, function ($q) use ($entityId) {
                $q->where('entity_id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Leads List All', $entityId)) {
            $query = Lead::whereHas('entity', function ($q) use ($entityId) {
                $q->where('id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Leads List', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            $query = Lead::whereIn('user_id', $childrensIds);
        } else {
            $query = Lead::where('id', 0);
        }
        $query = $query->select('leads.*')->when($request['with'] ?? null, function ($query, $with) {
          
            // Filter the relations that exist in the Lead model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Lead::class, $relation); // Check if the relation exists on the model
            })->toArray();

            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }

    public function getActivityLogsQuery($LeadId)
    {

        $lead = Lead::withTrashed()->find($LeadId);

        $preferenceIds = $lead->preferencesWithTrashed->pluck('id')->toArray() ?? [];
       
       
        $query = Activity::where('subject_id', $LeadId)->where('subject_type', 'App\Models\Lead') 
                ->when($preferenceIds, function ($q) use ($preferenceIds) {
                    $q->orWhere(function ($q) use ($preferenceIds) {
                        $q->whereIn('subject_id', $preferenceIds)->where('subject_type', 'App\Models\LeadPreference');
                    });
                });
        /*
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        $fullSql = vsprintf(str_replace('?', '%s', $sql), collect($bindings)->map(function ($binding) {
            return is_numeric($binding) ? $binding : "'$binding'";
        })->toArray());
        */

        return $query;
       
    }

    public function canEditLead($authUser, $lead)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Edit All', $lead->entity_id)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Edit')) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($lead->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function getNotesQuery(User $authUser, $leadId, $entityId)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Notes All', $entityId)) {
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            });
        } elseif ($authUser->hasPermissionTo('Leads Notes', $entityId)) {
            
            $userIds = getUserAllChildrenIds($authUser->id);
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->whereIn('created_by_id', $userIds);

        } else {
          
            // Show nothing
            return Note::query()->where('id', 0);
        }
    }

    public function canCreateLead($authUser, $requestData, $entityId)
    {
        $authUser = auth()->user();
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Create All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Create', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($requestData['user_id'], $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canDeleteLead($authUser, $Lead)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Delete All')) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Delete')) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($Lead->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function getEventsQuery(User $authUser, $lead, $entityId)
    {

        if($authUser->hasRole('Super Admin')) {
            return $lead->events();
        } elseif ($authUser->hasPermissionTo('Leads Events All', $entityId)) {
            return $lead->events()->whereHas('entity', function ($q) use ($entityId) {
                    $q->where('id', $entityId);
                });
        } elseif ($authUser->hasPermissionTo('Leads Events', $entityId)) {
            $userIds = getUserDirectChildrenIds($authUser->id);
            return $lead->events()->whereIn('created_by_id', $userIds); 
        }else {
            return $lead->events()->where('id', 0);
        }
        
    }

    public function create($requestData)
    {
        try {
            if (isset($requestData['user_id']) && User::where('id', $requestData['user_id'])->exists()) {
                $user = User::where('id', $requestData['user_id'])->first();
                $requestData['user_id'] = $user->id;
            }

            if (isset($requestData['entity']) && Entity::where('slug', $requestData['entity'])->exists()) {
                $category = Entity::where('slug', $requestData['entity'])->first();
                $requestData['entity_id'] = $category->id;
            }
            
            $requestData['status_id'] = Status::where('name', 'New')->where('model','App\Models\Lead')->first()->id;
            
            $model = Lead::create($requestData);
            $model->languages()->sync($requestData['languages'] ?? []);
            if ($requestData['types'] ?? []) {
                $model->types()->sync($requestData['types']);
            }

            if (!empty($requestData['listings'])) {

                $listingData = collect($requestData['listings'])->mapWithKeys(function ($listingId) {
                    return [$listingId => ['created_by_id' => auth()->id(), 'created_at' => now()]];
                })->toArray();

                $model->listings()->sync($listingData);
            }
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function update($model, $requestData)
    {
        try {

            if (isset($requestData['user_id'])) {
                $user = User::where('id', $requestData['user_id'])->first();
                $requestData['user_id'] = $user->id;
            }
            $model->update($requestData);

            if ($requestData['languages'] ?? null) {
                $model->languages()->sync($requestData['languages'] ?? []);
            }
            if ($updatedData['types'] ?? null) {
                $model->types()->sync($requestData['types']);
            }
            if (!empty($requestData['listings'])) {

                $listingData = collect($requestData['listings'])->mapWithKeys(function ($listingId) {
                    return [$listingId => ['created_by_id' => auth()->id(), 'created_at' => now()]];
                })->toArray();

                $model->listings()->sync($listingData);
            }
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function storeNote($requestData)
    {
        try {
            $model = Lead::where('uuid', $requestData['uuid'])->firstOrFail();

            if (isset($requestData['file'])) {
                $file = $requestData['file'];
                $path = 'upload/notes';
                $filename = $file->getClientOriginalName() . uniqid();
                $mimeType = $file->getMimeType();
                if(str_starts_with($file->getMimeType(), 'image/') && $mimeType !== 'image/svg+xml'){
                    $data = $this->saveImageWithVersions($file, $path, $filename, entitySlug: 'default', thumbnail: true, watermark: null, watermarkPosition: null);
                }else{
                    $data = $this->uploadDocument($file, $path, entitySlug: 'default');
                }  $data = $this->uploadDocument($file, $path, entitySlug: 'default');


                if (isset($data['files']['original'])) {
                    $requestData['attachment'] = $data['files']['original'];
                }
            }
            $note = Note::create($requestData);
            $model->notes()->attach($note->id, [
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return $note;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function createLeadEvent($requestData)
    {
        try {
            $model = Lead::where('uuid', $requestData['uuid'])->firstOrFail();

            $requestData['eventable_id'] = $model->id;
            $requestData['eventable_type'] = Lead::class;

            // if ($data['type']) {
            //     $type = Type::where('name', $data['type'])->first();
            //     $data['type_id'] = $type->id;
            // }

            $event = Event::create($requestData);

            if ($data['users'] ?? false) {
                $users = User::whereIn('uuid', $requestData['users'])->pluck('id');
                $event->users()->sync($users);
            }

            return $event;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function storePreference($model, $requestData)
    {
        try {
            $leadId = $model->id;
            $authUser = auth()->user();
            $userId = auth()->id(); // or $request->user()->id, depending on context
            // Check if preference_id exists for update or create a new one
            if (!empty($requestData['id'])) {
                // Update existing lead preference
                $preference = LeadPreference::where('id', $requestData['id'])
                    ->where('lead_id', $model->id)
                    ->firstOrFail();
                $preference->update($requestData);


                $existing = $preference->locations()->pluck('location_id')->toArray();
                $new = $requestData['locations'];

                // Detach removed locations
                $toDetach = array_diff($existing, $new);
                if (!empty($toDetach)) {
                    $preference->locations()->detach($toDetach);
                }
                $commonMessage = "$authUser->name updated a lead preference id $preference->id's";

                // Attach new or update existing
                foreach ($new as $locationId) {
                    if (in_array($locationId, $existing)) {
                        $preference->locations()->updateExistingPivot($locationId, [
                            'updated_by_id' => $userId,
                            'updated_at' => now()
                        ]);
                    } else {
                        //$this->logManyToManyChanges($model, 'locations', Location::class, $locationId ?? [], $commonMessage, 'name');

                        $preference->locations()->attach($locationId, [
                            'lead_id' => $leadId,
                            'created_by_id' => $userId,
                            'created_at' => now()
                        ]);
                    }
                }
                return [
                    'data' => $preference,
                    'message' => 'Lead Preference Updated Successfully',
                    'status' =>  Response::HTTP_OK
                ];
            } else {
                // Create new lead preference
                
                $requestData['lead_id'] = $leadId;
                $preference = LeadPreference::create($requestData);
                $commonMessage = "$authUser->name created a lead preference id $preference->id's";

                $locationPivotData = collect($requestData['locations'])->mapWithKeys(function ($locationId) use ($userId, $leadId) {
                    return [
                        $locationId => [
                            'lead_id' => $leadId,
                            'created_by_id' => $userId,
                            'created_at' => now(),
                        ]
                    ];
                });
                $this->logLeadLocations(
                    $preference,
                    'locations',
                    Location::class,
                    $locationPivotData->toArray(), // [id => ['lead_id' => ..., ...]]
                    $commonMessage,
                    'name'
                );
                //$preference->locations()->attach($locationPivotData);
                return [
                    'data' => $preference,
                    'message' => 'Lead Preference Created Successfully',
                    'status' =>  Response::HTTP_CREATED
                ];
            }
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function getStatusHistory($leadId, $request)
    {
        try {
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = LeadStatusHistory::where('lead_id', $leadId);
            $data = $query
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('note', 'ILIKE', "%$term%");
                })
                ->with('createdBy')
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
            $data->getCollection()->transform(function ($history) {
                return [
                    'id' => $history->id,
                    'description' => $history->description,
                    'status' => $history->status,
                    'note' => $history->note,
                    'lead_id' => $history->lead_id,
                    'user_id' => $history->user_id,
                    'created_at' => $history->created_at,
                    'updated_at' => $history->updated_at,
                    'created_by_id' => $history->created_by_id,
                    'createdBy' => UserMiniResource::make($history->createdBy),
                ];
            });
            return $data;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function getUserHistory($leadId, $request)
    {
        try {
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = LeadUserHistory::where('lead_id', $leadId, $request);
            $data = $query
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('description', 'ILIKE', "%$term%");
                })
                ->with('createdBy', 'user')
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
            $data->getCollection()->transform(function ($history) {
                return [
                    'id' => $history->id,
                    'description' => $history->description,
                    'lead_id' => $history->lead_id,
                    'user_id' => $history->user_id,
                    'created_at' => $history->created_at,
                    'updated_at' => $history->updated_at,
                    'created_by_id' => $history->created_by_id,
                    'createdBy' => UserMiniResource::make($history->createdBy),
                ];
            });
            return $data;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function logLeadLocations($model, $relationName, $relationModel, array $newData, string $logMessage = 'Updated', string $columnName = 'id')
    {
        $existingData = $model->$relationName()->pluck($columnName)->toArray();
    
        // If pivot data is used, extract keys (IDs) only for logging
        $newIds = array_keys($newData);
    
        // Get new items for logging by their column name (e.g. name or id)
        $newItems = $relationModel::whereIn('id', $newIds)->pluck($columnName)->toArray();
    
        // Sort for consistent comparison
        sort($existingData);
        sort($newItems);
    
        if ($existingData !== $newItems) {
            activity()
                ->performedOn($model)
                ->withProperties([
                    'old' => $existingData,
                    'attributes' => $newItems
                ])
                ->log($logMessage . ' ' . ucfirst($relationName));
        }
    
        // Always sync with pivot data (even if no change, for update)
        $model->$relationName()->sync($newData);
    }
}
