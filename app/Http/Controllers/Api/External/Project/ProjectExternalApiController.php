<?php

namespace App\Http\Controllers\Api\External\Project;

use App\Http\Controllers\Controller;
use App\Http\Resources\External\Project\ProjectExternalResource;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

// Traits
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Traits\LogsRelationships;

// Service
use App\Services\Project\ProjectService;

// Requests
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Requests\Project\StoreProjectCategoryBed;
use App\Http\Requests\Project\Category\StoreProjectCategoryRequest;

// Requests
use App\Http\Resources\Project\ProjectResource;
use App\Http\Resources\Project\ProjectViewResource;
use App\Http\Resources\Project\ProjectCategoryResource;
use App\Http\Resources\Project\ProjectPaymentPlanResource;

// Models
use App\Models\ProjectCategory;
use App\Models\Developer;
use App\Models\Document;
use App\Models\Entity;
use App\Models\Media;
use App\Models\Note;
use App\Models\Project;
use App\Models\Type;

use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;


class ProjectExternalApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;
    use LogsRelationships;

    public function __construct(public ProjectService $service)
    {
    }
    public function index(Request $request)
    {
        try {


            $authUser = auth()->user();
            if ($authUser->cannot('Projects List')) {
                return $this->sendPermissionDenied();
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');

            $query = Project::query();
            $relations = [
                'categories' => 'category_id',
            ];

            $searchQuery = $request->input('searchTerm');

            $searchFields = ['name', 'slug', 'description'];
            $filters = $request->input('filters', []);

            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $query->orderBy($sortColumn, $sortDirection);
            $query->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Project::class, $relation); // Check if the relation exists on the model
                })->toArray();
                return $query->with($validRelations);
            });
            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            $data = ProjectExternalResource::collection($dataPaginated);

            return $this->sendPaginationResponse($data, 'Projects retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function addProjectFiles(Request $request)
    {
        $request->validate([
            'uuid' => 'required|exists:projects,uuid',
            'attachments' => 'required|array',
            'attachments.*' => 'required|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp|max:40240',
            'type_id' => 'nullable|exists:types,id',
            'type' => 'required|in:Image,Document,Floor Plan'
        ]);

        $authUser = auth()->user();
        $superAdmin = $authUser->hasRole("Super Admin");
        $project = Project::where('uuid', $request->uuid)->firstOrFail();

        $watermarkImage = null;
        $watermarkPosition = null;

        if ($authUser->hasPermissionTo('Projects Edit')) {
            $images = $request->attachments;
            $typeId = $request->type_id ?? Type::where('name', 'Image')->first()->id;

            $order = Media::whereHas('projects', function ($q) use ($project) {
                $q->where('projects.id', $project->id);
            })->max('display_order') ?? 0;

            $filesData = [
                'media' => [],
                'documents' => [],
                'floorplan' => [],
            ];

            $meta = $request->meta;

            foreach ($images as $key => $image) {
                $order++;
                $file = $image;
                $filename = $file->getClientOriginalName() . uniqid();
                $path = 'upload/listings';

                $fileData = [
                    'name' => $request->names[$key] ?? $filename,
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
                    $data = $this->saveImageWithVersions($file, $path, $filename, thumbnail: true, watermark: $watermarkImage, watermarkPosition: $watermarkPosition);
                    if (isset($data['files'])) {
                        $fileData['full_path'] = $data['files']['watermark'] ?? $data['files']['original'];
                        $fileData['thumbnail_path'] = $data['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $data['files']['original'] ?? null;
                    }
                    $filesData['media'][] = $fileData;
                } elseif ($request->type == "Floor Plan") {
                    $data = $this->saveImageWithVersions($file, $path, $filename, thumbnail: true, watermark: $watermarkImage, watermarkPosition: $watermarkPosition);
                    if (isset($data['files'])) {
                        $fileData['full_path'] = $data['files']['watermark'] ?? $data['files']['original'];
                        $fileData['thumbnail_path'] = $data['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $data['files']['original'] ?? null;
                        $fileData['meta'] = !empty($meta[$key]) ? json_decode($meta[$key], true) : null;
                    }
                    $filesData['floorplan'][] = $fileData;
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
            $commonMessage = "$authUser->name updated a Project named $project->name's";

            foreach ($filesData['documents'] ?? [] as $fileData) {
                $document = Document::create(array_merge($fileData, ['user_id' => $authUser->id]));
                $documentIds[] = $document->id;
            }

            foreach ($filesData['media'] ?? [] as $fileData) {
                $media = Media::create(array_merge($fileData, ['user_id' => $authUser->id]));
                $mediaIds[] = $media->id;
            }

            foreach ($filesData['floorplan'] ?? [] as $fileData) {
                $floorplan = Media::create(array_merge($fileData, ['user_id' => $authUser->id]));
                $floorplanIds[] = $floorplan->id;
            }

            if (!empty($mediaIds)) {

                // Log media changes **before attaching new ones**
                $this->logManyToManyMediaChanges($project, 'galleryMedia', Media::class, $mediaIds, $commonMessage, 'id', 'add');

                // Attach new media to the project
                $project->media()->attach($mediaIds);
            }

            if (!empty($floorplanIds)) {

                // Log media changes **before attaching new ones**
                $this->logManyToManyMediaChanges($project, 'floorPlanMedia', Media::class, $floorplanIds, $commonMessage, 'id', 'add');
                // Attach new media to the project
                $project->media()->attach($floorplanIds);
            }

            if (!empty($documentIds)) {

                // Log media changes **before attaching new ones**
                $this->logManyToManyDocumentsChanges($project, 'documents', Document::class, $documentIds, $commonMessage, 'id', 'add');

                $project->documents()->attach($documentIds);
            }
            return $this->sendSuccessResponse();
        } else {
            return $this->sendPermissionDenied();
        }
    }

    public function store(StoreProjectRequest $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Projects Create')) {
                return $this->sendPermissionDenied();
            }

            $requestData = $request->validated();

            $superAdmin = $authUser->hasRole('Super Admin');

            $developer = Developer::where('uuid', $requestData['developer_uuid'])->firstOrFail();
            $requestData['developer_id'] = $developer->id;
            $project = Project::create($requestData);

            // foreach ($requestData['categories'] as $category) {
            //     $categoryId = $category;
            //     $projectCategory = ProjectCategory::create([
            //         'project_id' => $project->id,
            //         'category_id' => $categoryId,
            //     ]);
            // }
            $project->amenities()->attach($requestData['amenities'] ?? []);
            $project->load('amenities','developer','location','categories','paymentPlans');
            return $this->sendDataResponse(ProjectExternalResource::make($project), 'Project created successfully', status: Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function show2($uuid, Request $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Projects View')) {
                return $this->sendPermissionDenied();
            }
            $with = [
                'developer',
                    'amenities',
                    'categories.beds.groups',
                    'paymentPlans',
                    'paymentPlans.rows'
                ];
            $project = Project::when($with, function ($q, $with) {
                return $q->with($with);
            })->where('uuid', $uuid)->firstOrFail();

            $project->categories->each(function ($category) {
                $category->name = $category->category->name;
                unset($category->category);
                $category->beds->each(function ($bedRelation) {
                    $bedRelation->name = $bedRelation->bed->name ?? null;
                    unset($bedRelation->bed); // remove full bed object
                });
            });


            $data = new ProjectViewResource($project);

            return $this->sendDataResponse($data, 'Project fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function show($uuid, Request $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Projects View')) {
                return $this->sendPermissionDenied();
            }
            // $with = [
            //     'developer',
            //     'amenities',
            //     'categories.beds.groups',
            //     'paymentPlans',
            //     'paymentPlans.rows'
            // ];
            $project = Project::when($request->with, function ($query, $with) {

                // Filter the relations that exist in the developer model
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Project::class, $relation); // Check if the relation exists on the model
                })->toArray();
                // Load only valid relations
                return $query->with($validRelations);
            })->where('uuid', $uuid)->firstOrFail();

            // $project->categories->each(function ($category) {
            //     $category->name = $category->category->name;
            //     unset($category->category);
            //     $category->beds->each(function ($bedRelation) {
            //         $bedRelation->name = $bedRelation->bed->name ?? null;
            //         unset($bedRelation->bed); // remove full bed object
            //     });
            // });


            $data = new ProjectViewResource($project);

            return $this->sendDataResponse($data, 'Project fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function updateProjectMedia(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:projects,uuid',
                'photos' => 'required|array',

            ]);


            if ($authUser->hasPermissionTo('Projects Edit')) {

                foreach ($request->photos as $photo) {
                    $mediaObj = Media::where('uuid', $photo['photo_uuid'])->firstOrFail();
                    if (isset($photo['display_order'])) {
                        $mediaObj->display_order = $photo['display_order'];
                    }
                    if (isset($photo['title'])) {
                        $mediaObj->title = $photo['title'];
                    }
                    if (isset($photo['meta'])) {
                        $mediaObj->meta = $photo['meta'];
                    }

                    $mediaObj->save();
                }

                return $this->sendSuccessResponse(trans('messages.Project Media Updated Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function update(UpdateProjectRequest $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Projects Edit')) {
                return $this->sendPermissionDenied();
            }

            $requestData = $request->validated();
            $model = Project::where('uuid', $uuid)->firstOrFail();
            $data = $this->service->update($model, $requestData);

            return $this->sendDataResponse(ProjectResource::make($data), 'Project updated successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function destroy($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Projects Delete')) {
                return $this->sendPermissionDenied();
            }
            $project = Project::where('uuid', $uuid)->firstOrFail();
            $project->delete();
            return $this->sendSuccessResponse('Success','Project deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    public function getProjectActivityLogs(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:projects,uuid',
                'created_at' => 'nullable|date_format:Y-m-d'
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $project = Project::where('uuid', $request->uuid)->first() ?? [];

            if (empty($project) || $authUser->cannot('Projects Activity Logs')) {
                return $this->sendPermissionDenied();
            }
            $logs = Activity::where('subject_type', "App\Models\Project")
                ->where('subject_id', $project->id)
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where(function ($q) use ($term) {
                        $q->where('properties', 'ILIKE', "%$term%")->orWhere('description', 'ILIKE', "%$term%");
                    });
                })
                ->when($request->created_at, function ($q, $created_at) {
                    $q->whereDate('created_at', "<=", $created_at);
                })
                ->with('causer')
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            return $this->sendPaginationResponse($logs);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function createProjectNote(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:projects,uuid',
                'note' => 'required|string',
                'attachment' => 'nullable|string',

            ]);

            $project = Project::where('uuid', $data['uuid'])->firstOrFail();

            $note = Note::create($data);
            $project->notes()->attach($note->id, [
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return $this->sendSuccessResponse($note, message: trans('messages.Project Note Created Successfully'));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getProjectNotes(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:projects,uuid',

            ]);

            $project = Project::where('uuid', $data['uuid'])->firstOrFail();

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');

            $notes = Note::whereHas('projects', fn($q) => $q->where('projects.id', $project->id))
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('note', 'ILIKE', "%$term%");
                })
                ->orderBy($sortColumn, $sortDirection)
                ->with('createdBy')
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            return $this->sendPaginationResponse($notes);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    // getDeveloperProjects
    public function getDeveloperProjects(Request $request)
    {
        try {
            $data = $request->validate([
                'id' => 'required|exists:developers,id',
            ]);

            $developer = Developer::where('id', $data['id'])->firstOrFail();
            $projects = Project::where('developer_id', $developer->id)->get();
            return $this->sendDataResponse(ProjectResource::collection($projects));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function logManyToManyMediaChanges($model, $relationType, $relationModel, $newData, $logMessage = 'Updated', $columnName = 'id', $operate = 'add')
    {
        // Determine the correct relation method dynamically
        $relationMethod = $relationType === 'galleryMedia' ? 'galleryMedia' : ($relationType === 'floorPlanMedia' ? 'floorPlanMedia' : null);

        if (!$relationMethod || !method_exists($model, $relationMethod)) {
            Log::error("Invalid media relation type: {$relationType}");
            return;
        }

        // Fetch existing media filtered by type
        $existingData = $model->$relationMethod()
            ->select("media.full_path", "media.id")
            ->pluck("media.full_path", "media.id")
            ->toArray();


        if ($operate == "add") {
            // Merge existing data with new media IDs
            $mergedIds = array_unique(array_merge(array_keys($existingData), $newData));


            ksort($existingData);

            // Fetch only media items matching the merged IDs and type
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->whereHas('type', function ($query) use ($relationType) {
                    $query->where('name', $relationType === 'galleryMedia' ? 'Image' : 'Floor Plan');
                })
                ->pluck("full_path", "id")
                ->toArray();

            ksort($newItems);


            if ($existingData !== $newItems) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($newItems),
                    ])
                    ->log($logMessage . ' ' . ucwords(preg_replace('/([a-z])([A-Z])/', '$1 $2', $relationType)));
            }
        } else {
            // Get IDs of media that should remain after removal
            $mergedIds = array_keys(array_diff_key($existingData, array_flip($newData)));


            // Fetch the remaining media items
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->whereHas('type', function ($query) use ($relationType) {
                    $query->where('name', $relationType === 'galleryMedia' ? 'Image' : 'Floor Plan');
                })
                ->pluck("full_path", "id")
                ->toArray();

            // Merge existing data with new items and set missing ones to null
            $resultMedia = $existingData;

            foreach ($resultMedia as $id => $path) {
                if (!isset($newItems[$id])) {
                    $resultMedia[$id] = null; // Mark as removed
                }
            }


            if ($existingData !== $resultMedia) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($resultMedia),
                    ])
                    ->log($logMessage . ' ' . ucwords(preg_replace('/([a-z])([A-Z])/', '$1 $2', $relationType)));
            }
        }
    }

    public function logManyToManyDocumentsChanges($model, $relationName, $relationModel, $newData, $logMessage = 'Updated', $columnName = 'id', $operate = 'add', $type = 'galleryMedia')
    {
        // Get the existing related media full paths
        $existingData = $model->$relationName()
            ->select("documents.full_path", "documents.id") // Explicitly select from media table
            ->pluck("documents.full_path", "documents.id")  // Prevent ambiguity
            ->toArray();

        if ($operate == "add") {
            // Add new data to existing data and remove duplicates
            $mergedIds = array_unique(array_merge(array_keys($existingData), $newData));

            ksort($existingData);

            // Get the new media full paths
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->pluck("full_path", "id") // No need for alias here, it's a direct query
                ->toArray();

            ksort($newItems);

            if ($existingData !== $newItems) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($newItems),
                    ])
                    ->log($logMessage . ' ' . ucfirst($relationName));
            }
        } else {
            // Remove data from existing data that is not in newData
            $mergedIds = array_keys(array_diff_key($existingData, array_flip($newData)));

            // Get the media items corresponding to the remaining IDs
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->pluck("full_path", "id")
                ->toArray();

            // Merge existing data with new items, and set missing items to null
            $resultMedia = $existingData;

            foreach ($resultMedia as $id => $path) {
                if (!isset($newItems[$id])) {
                    // Set to null if not found in newItems
                    $resultMedia[$id] = null;
                }
            }

            if ($existingData !== $resultMedia) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($resultMedia),
                    ])
                    ->log($logMessage . ' ' . ucfirst($relationName));
            }
        }
    }
    public function addProjectCategoryBeds(StoreProjectCategoryBed $request)
    {
        try{
            $requestData = $request->validated();
            $project = Project::where('uuid', $requestData['uuid'])->firstOrFail();
            foreach($requestData['categories'] as $data){
                $categoryId = $data['id'];
                $categoryBeds = $data['beds'];
                $project->beds()->sync($categoryId ?? []);

            }
            return response()->json($requestData);

        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function homesh_index(Request $request)
    {
        try {
            $request->validate([
                'with' => 'nullable|array',
                'filters' => 'nullable|array',
                'filters.*.field' => 'required|string',
                'filters.*.value' => 'nullable|string',
                'filters.*.operator' => 'nullable|string',
            ]);

            // $request['with'] = collect($request->input('with', []))->toArray();

            $query = Project::query();

            $relations = [
                'categories' => 'category_id',
            ];
            $filters = $request->input('filters', []);
            //$filters = $this->replaceUuidWithIdFromFilters($request->input('filters', []));
            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'slug', 'description'];
            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $query->orderBy($sortColumn, $sortDirection);
            $query->when($request->with, function ($query, $with) {

                // Filter the relations that exist in the developer model
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Project::class, $relation); // Check if the relation exists on the model
                })->toArray();
                // Load only valid relations
                return $query->with($validRelations);
            });
            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            $data = ProjectResource::collection($dataPaginated);

            return $this->sendPaginationResponse($data, 'Projects retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getProjectCategory($uuid)
    {
        try{
            $authUser = auth()->user();
            $project = Project::where('uuid', $uuid)->firstOrFail();
            $data = ProjectCategoryResource::collection($project->categories);
            return $this->sendDataResponse($data,'Success','Project`s Categories retrieved successfully');
        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getProjectPaymentPlans($uuid)
    {
        try{
            $authUser = auth()->user();
            $project = Project::where('uuid', $uuid)->firstOrFail();
            $data = ProjectPaymentPlanResource::collection($project->paymentPlans);
            return $this->sendDataResponse($data,'Success','Project`s Payment Plans retrieved successfully');
        }catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
