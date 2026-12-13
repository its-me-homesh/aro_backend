<?php

namespace App\Services\Listing;

use App\Traits\FilesTrait;
use Illuminate\Support\Facades\Log;

// Resource
use App\Http\Resources\User\UserMiniResource;

// Trait
use App\Traits\LogsRelationships;

// Models
use Spatie\Activitylog\Models\Activity;
use anlutro\LaravelSettings\Facade as Setting;
use App\Models\Listing;
use App\Models\Note;
use App\Models\User;
use App\Models\Project;
use App\Models\Amenity;
use App\Models\Entity;
use App\Models\ListingUserHistory;
use App\Models\ListingStatusHistory;
use App\Models\Type;
use App\Models\Media;
use App\Models\Document;
use App\Models\View;
use App\Models\ListingDocument;

use Exception;

class ListingService
{
    use FilesTrait;
    use LogsRelationships;
    /**
     * Get the Listings based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getListingsQuery(User $authUser, $request, $entityId)
    {
        if ($authUser->hasRole('Super Admin')) {
            $query = Listing::when($entityId, function ($q) use ($entityId) {
                $q->where('entity_id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Listings List All', $entityId)) {
            $query =  Listing::whereHas('entity', function ($q) use ($entityId) {
                $q->where('id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Listings List', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            $query =  Listing::whereHas('entity', function ($q) use ($entityId) {
                $q->where('id', $entityId);
            })->where(function ($q) use ($childrensIds, $request) {
                $q->whereIn('user_id', $childrensIds)
                    ->orWhere('created_by_id', $childrensIds)
                    ->when($request->user_quick_filter == "all", function ($q) use ($childrensIds) {
                        $q->orWhere(function ($q) {
                            $q->whereIn('status', ['Published', 'Unpublished Pending']);
                        });
                    });
            });
        } else {
            $query = Listing::where('id', 0);
        }
        $query = $query->when($request['with'] ?? null, function ($query, $with) {
            // Filter the relations that exist in the Listing model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Listing::class, $relation); // Check if the relation exists on the model
            })->toArray();

            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }

    public function getActivityLogsQuery($listingId)
    {
        $listing = Listing::withTrashed()->find($listingId);

        $documentIds = $listing->documentsWithTrashed->pluck('id')->toArray() ?? [];
        $galleryIds = $listing->galleryWithTrashed->pluck('id')->toArray() ?? [];
        $floorPlanIds = $listing->floorPlansWithTrash->pluck('id')->toArray() ?? [];
       
        $query = Activity::where('subject_id', $listingId)->where('subject_type', 'App\Models\Listing')
                ->when($documentIds, function ($q) use ($documentIds) {
                    $q->orWhere(function ($q) use ($documentIds) {
                        $q->whereIn('subject_id', $documentIds)->where('subject_type', 'App\Models\Document');
                    });
                })->when($galleryIds, function ($q) use ($galleryIds) {
                    $q->orWhere(function ($q) use ($galleryIds) {
                        $q->whereIn('subject_id', $galleryIds)->where('subject_type', 'App\Models\Media');
                    });
                })->when($floorPlanIds, function ($q) use ($floorPlanIds) {
                    $q->orWhere(function ($q) use ($floorPlanIds) {
                        $q->whereIn('subject_id', $floorPlanIds)->where('subject_type', 'App\Models\Media');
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

    public function getNotes(User $authUser, $listingId, $entityId, $request)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Notes All', $entityId)) {
            $notesQuery =  Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            });
        } elseif ($authUser->hasPermissionTo('Listings Notes', $entityId)) {
            $userIds = getUserAllChildrenIds($authUser->id);
            $notesQuery =  Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('created_by_id', $userIds);
        } else {
            // Show nothing
            $notesQuery = Note::query()->where('id', 0);
        }

        $sortColumn = request()->input('sortBy', 'created_at') ?? 'created_at'; // Default to 'id' if no sorting column is provided
        $sortDirection = request()->input('orderBy', 'desc') ?? 'desc';
        $page = $request->input('page', 1);
        $perPage = $request->input('itemsPerPage', 10);

        $notes = $notesQuery->when($request->searchTerm, function ($q, $term) {
                    $q->where('note', 'ILIKE', "%$term%");
                })
                ->orderBy($sortColumn, $sortDirection)
                ->with('createdBy')
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
            
        $notes->getCollection()->transform(function ($note) {
            return [
                'id' => $note->id,
                'note' => $note->note,
                'attachment' => $note->attachment,
                'created_at' => $note->created_at,
                'updated_at' => $note->updated_at,
                'createdBy' => UserMiniResource::make($note->createdBy),
            ];
        });
        return $notes;
    }

    public function getEventsQuery(User $authUser, $listing)
    {
        if ($authUser->hasPermissionTo('Listings Events Level 6')) {
            // Show all listings
            return $listing->events();
        } elseif ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Events All')) {
            // Show all listings
            $userIds = getUserDirectChildrenIds($authUser->id);
            return $listing->events()->whereIn('created_by_id', $userIds);
        } else {
            // Show nothing
            return $listing->events()->where('id', 0);
        }
    }
    public function create($requestData)
    {
        try {
            if (isset($requestData['project_id']) && Project::where('id', $requestData['project_id'])->exists()) {
                $project = Project::where('id', $requestData['project_id'])->first();
                $requestData['developer_id'] = $project?->developer?->id;
                $requestData['location_id'] = $project?->location?->id;
            }

            if (isset($requestData['user_id']) && User::where('id', $requestData['user_id'])->exists()) {
                $user = User::where('id', $requestData['user_id'])->first();
                $requestData['user_id'] = $user->id;
            }

            if (isset($requestData['entity']) && Entity::where('slug', $requestData['entity'])->exists()) {
                $category = Entity::where('slug', $requestData['entity'])->first();
                $requestData['entity_id'] = $category->id;
            }
            $requestData['purpose'] = 'Sale';
            $requestData['state'] = 'Developer';
            $requestData['status'] = 'Draft';

            $data = Listing::create($requestData);
            return $data;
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
            $authUser = auth()->user();

            if (isset($requestData['entity']) && Entity::where('slug', $requestData['entity'])->exists()) {
                $entity = Entity::where('slug', $requestData['entity'])->first();
                $requestData['entity_id'] = $entity->id;
            }

            if (isset($requestData['project_id']) && Project::where('id', $requestData['project_id'])->exists()) {
                $project = Project::findOrFail($requestData['project_id']);
                $requestData['developer_id'] = $project?->developer?->id;
                $requestData['location_id'] = $project?->location?->id;
            }

            if (isset($requestData['user_id']) && User::where('id', $requestData['user_id'])->exists()) {
                $user = User::where('id', $requestData['user_id'])->first();
                $requestData['user_id'] = $user->id;
            }

            $model->update($requestData);

            $commonMessage = "$authUser->name updated a listing ref_number $model->ref_number's";
        
            if (isset($requestData['views'])) {
                $this->logManyToManyChanges($model, 'views', View::class, $requestData['views'] ?? [], $commonMessage, 'name');
                $model->views()->sync($requestData['views']);
            }
            if (isset($requestData['amenities'])) {
                $this->logManyToManyChanges($model, 'amenities', Amenity::class, $requestData['amenities'] ?? [], $commonMessage, 'name');
                $model->amenities()->sync($requestData['amenities']);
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
            $listing = Listing::where('uuid', $requestData['uuid'])->firstOrFail();

            if (isset($requestData['file'])) {
                $file = $requestData['file'];
                $path = 'upload/notes';
                $filename = $file->getClientOriginalName() . uniqid();
                $mimeType = $file->getMimeType();
                if(str_starts_with($file->getMimeType(), 'image/') && $mimeType !== 'image/svg+xml'){
                    $data = $this->saveImageWithVersions($file, $path, $filename, entitySlug: 'default', thumbnail: true, watermark: null, watermarkPosition: null);
                }else{
                    $data = $this->uploadDocument($file, $path, entitySlug: 'default');
                }
                
                if (isset($data['files']['original'])) {
                    $requestData['attachment'] = $data['files']['original'];
                }
                
            }
            $note = Note::create($requestData);
            $listing->notes()->attach($note->id, [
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
    public function getStatusHistory($listingId, $request)
    {
        try {
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = ListingStatusHistory::where('listing_id', $listingId);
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
                    'listing_id' => $history->listing_id,
                    'status' => $history->status,
                    'ref_number' => $history->ref_number,
                    'created_at' => $history->created_at,
                    'updated_at' => $history->updated_at,
                    'createdBy' => $history->createdBy ? UserMiniResource::make($history->createdBy) : null,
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
    public function getUserHistory($listingId, $request)
    {
        try {
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = ListingUserHistory::where('listing_id', $listingId, $request);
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
                    'listing_id' => $history->listing_id,
                    'user_id' => $history->user_id,
                    'created_at' => $history->created_at,
                    'updated_at' => $history->updated_at,
                    'created_by_id' => $history->created_by_id,
                    'createdBy' => $history->createdBy ? UserMiniResource::make($history->createdBy) : null,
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

    public function addListingFiles($listing, $request)
    {
        try {
            $authUser = auth()->user();

            $watermarkImage = Setting::get('watermarkUrl') ?? null;
            $watermarkPosition = Setting::get('watermark_position') ?? "top-right";
            $entitySlug = $listing->entity->slug;

            $images = $request->attachments;
            if ($request->type_id) {
                $typeId = $request->type_id;
            } else {
                if (Type::where('name', $request->type)->exists()) {
                    $typeId = Type::where('name', $request->type)->first()->id;
                } else {
                    $typeId = $request->type_id ?? Type::where('name', 'Image')->first()->id;
                }
            }

            $order = Media::whereHas('listings', function ($q) use ($listing) {
                $q->where('listings.id', $listing->id);
            })->max('display_order') ?? 0;

            $filesData = [
                'media' => [],
                'documents' => [],
                'floorPlan' => []
            ];

            foreach ($images as $key => $image) {
                $order++;
                $file = $image;
                $filename = $file->getClientOriginalName() . uniqid();
                $path = 'upload/listings';

                $fileData = [
                    'file_name' => $file->getClientOriginalName(),
                    'name' => $request->names[$key] ?? $filename,
                    'description' => $request->description[$key] ?? null,
                    'password' => $request->passwords[$key] ?? null,
                    'expiry_date' => $request->expiry_dates[$key] ?? null,
                    'description' => $request->descriptions[$key] ?? null,
                    'display_order' => $request->display_orders[$key] ?? $order,
                    'type_id' => $typeId,
                    'type' => $request->type,
                ];

                if ($request->type == 'Document') {
                    $data = $this->uploadDocument($file, $path);
                    if (isset($data['files'])) {
                        $fileData['full_path'] = $data['files']['watermark'] ?? $data['files']['original'];
                        $fileData['thumbnail_path'] = $data['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $data['files']['original'] ?? null;
                    }
                    $filesData['documents'][] = $fileData;
                } elseif ($request->type == "Image") {
                    $data = $this->saveImageWithVersions($file, $path, $filename, entitySlug: $entitySlug, thumbnail: true, watermark: $watermarkImage, watermarkPosition: $watermarkPosition);
                    if (isset($data['files'])) {
                        $fileData['full_path'] = $data['files']['watermark'] ?? $data['files']['original'];
                        $fileData['thumbnail_path'] = $data['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $data['files']['original'] ?? null;
                    }
                    $filesData['media'][] = $fileData;
                } elseif ($request->type == "Floor Plan") {
                    $data = $this->saveImageWithVersions($file, $path, $filename, entitySlug: $entitySlug, thumbnail: true, watermark: $watermarkImage, watermarkPosition: $watermarkPosition);
                    if (isset($data['files'])) {
                        $fileData['full_path'] = $data['files']['watermark'] ?? $data['files']['original'];
                        $fileData['thumbnail_path'] = $data['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $data['files']['original'] ?? null;
                    }
                    $filesData['floorPlan'][] = $fileData;
                }
            }
            // Remove empty media and documents keys
            $filesData = array_filter($filesData, function ($value) {
                return !empty($value);
            });
            // Direct Creation
            $mediaIds = [];
            $floorplanIds = [];
            $documentIds = [];

            foreach ($filesData['documents'] ?? [] as $fileData) {
                $document = Document::create(array_merge($fileData, ['user_id' => $authUser->id]));
                $documentIds[] = $document->id;
            }

            foreach ($filesData['media'] ?? [] as $fileData) {
                $media = Media::create(array_merge($fileData, ['user_id' => $authUser->id]));
                $mediaIds[] = $media->id;
            }

            foreach ($filesData['floorPlan'] ?? [] as $fileData) {
                $media = Media::create(array_merge($fileData, ['user_id' => $authUser->id]));
                $floorplanIds[] = $media->id;
            }

            if (!empty($mediaIds)) {
                $listing->media()->attach($mediaIds);
            }

            if (!empty($floorplanIds)) {
                $listing->media()->attach($floorplanIds);
            }
            
            if (!empty($documentIds)) {
                $listing->documents()->attach($documentIds);
            }
            return $filesData;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }
    public function updateListingFiles($listing, $request)
    {
        try {
            $authUser = auth()->user();
            $mediaChanges = [];
            $mediaIds = [];

            foreach ($request->attachments as $photo) {

                $mediaObj = Media::where('uuid', $photo['uuid'])->firstOrFail();
                // Track all media IDs in one array
                $mediaIds[] = $mediaObj->id;
                // Prepare changes to be recorded for approval
                $changes = [
                    'display_order' => [
                        'old' => $mediaObj->display_order,
                        'new' => $photo['display_order']
                    ]
                ];

                if (isset($photo['title'])) {
                    $changes['title'] = [
                        'old' => $mediaObj->title,
                        'new' => $photo['title']
                    ];
                }

                $mediaChanges[] = [
                    'media_id' => $mediaObj->id,
                    'changes' => $changes
                ];
            }

            $commonMessage = "$authUser->name updated a listing ref_number $listing->ref_number's";
            // Apply the changes directly
            foreach ($mediaChanges as $change) {
                $mediaObj = Media::find($change['media_id']);
                $mediaObj->update([
                    'display_order' => $change['changes']['display_order']['new'],
                    'title' => $change['changes']['title']['new'] ?? $mediaObj->title
                ]);
            }
            return true;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to updating files#. {$message} (Line: {$line}, File: {$file})");
        }
    }
    public function deleteListingFiles($listing, $request)
    {
        try {
            $authUser = auth()->user();
            $mediaToRemove = [];
            $documentsToRemove = [];
            $attachmentType = $request->type;

            if ($attachmentType == "Image") {
                $medias = Media::whereIn('uuid', $request->attachment_uuids)->get();
                foreach ($medias as $media) {
                    $mediaToRemove[] = [
                        'id' => $media->id,
                        'uuid' => $media->uuid,
                        'thumbnail_path' => $media->thumbnail_path,
                        'type' => 'Image'
                    ];
                }
            } elseif ($attachmentType == "Floor Plan") {
                $medias = Media::whereIn('uuid', $request->attachment_uuids)->get();
                foreach ($medias as $media) {
                    $floorPlanToRemove[] = [
                        'id' => $media->id,
                        'uuid' => $media->uuid,
                        'thumbnail_path' => $media->thumbnail_path,
                        'type' => 'Floor Plan'
                    ];
                }
            } elseif ($attachmentType == "Document") {
                $documents = Document::whereIn('uuid', $request->attachment_uuids)->get();
                foreach ($documents as $document) {
                    $documentsToRemove[] = [
                        'id' => $document->id,
                        'uuid' => $document->uuid,
                        'name' => $document->name,
                        'full_path' => $document->full_path,
                        'type' => 'Document'
                    ];
                }
            }
            $commonMessage = "$authUser->name updated a listing ref_number $listing->ref_number's";
            // Delete the files immediately
            foreach ($mediaToRemove ?? [] as $attachment) {

                $listing->media()->updateExistingPivot($attachment['id'], [
                    'deleted_at' => now(),
                    'deleted_by_id' => auth()->id(),
                ]);

               // $listing->media()->detach([$attachment['id']]);
                Media::find($attachment['id'])->delete();
            }
            foreach ($floorPlanToRemove ?? [] as $attachment) {
               $listing->media()->updateExistingPivot($attachment['id'], [
                'deleted_at' => now(),
                'deleted_by_id' => auth()->id(),
                ]);

                //$listing->media()->detach([$attachment['id']]);
                Media::find($attachment['id'])->delete();
            }
            foreach ($documentsToRemove ?? [] as $attachment) {
                // $listing->documents()->detach([$attachment['id']]);
                $listing->documents()->updateExistingPivot($attachment['id'], [
                    'deleted_at' => now(),
                    'deleted_by_id' => auth()->id(),
                ]);
                Document::find($attachment['id'])->delete();
            }
            return true;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to fetch note#. {$message} (Line: {$line}, File: {$file})");
        }
    }
}
