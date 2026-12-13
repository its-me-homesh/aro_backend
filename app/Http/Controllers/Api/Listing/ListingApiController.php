<?php

namespace App\Http\Controllers\Api\Listing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;
use anlutro\LaravelSettings\Facade as Setting;
use App\Helpers\ListingActionNotifier;
use App\Helpers\MailHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;


// Traits
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Traits\LogsRelationships;

// Services
use App\Services\Listing\ListingService;
use App\Services\Listing\ListingPermissionService;
use App\Services\Listing\LocationService;

// Resources 
use App\Http\Resources\Listing\ListingListResource;
use App\Http\Resources\Listing\ListingViewResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Note\NoteResource;

// Requests
use App\Http\Requests\Listing\StoreListingNoteRequest;
use App\Http\Requests\Listing\UpdateListingFileRequest;
use App\Http\Requests\Listing\ValidateListingEntityRequest;
use App\Http\Requests\Listing\GetListingRequest;
use App\Http\Requests\Listing\GetListingListRequest;
use App\Http\Requests\Listing\StoreListingEventRequest;
use App\Http\Requests\Listing\StoreListingRequest;
use App\Http\Requests\Listing\UpdateListingRequest;
use App\Http\Requests\Listing\DeleteListingRequest;
use App\Http\Requests\Listing\GetListingActivityLogRequest;
use App\Http\Requests\Listing\AddListingFileRequest;
use App\Http\Requests\Listing\DeleteListingFileRequest;
use App\Http\Requests\Listing\CheckListingUnitDuplicationRequest;

// Models
use App\Models\Amenity;
use App\Models\Approval;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Document;
use App\Models\Entity;
use App\Models\Event;
use App\Models\Listing;
use App\Models\ListingAmenity;
use App\Models\ListingMedia;
use App\Models\ListingNote;
use App\Models\ListingPortal;
use App\Models\ListingPortalRequest;
use App\Models\ListingStatusHistory;
use App\Models\ListingUserHistory;
use App\Models\Location;
use App\Models\Media;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Portal;
use App\Models\Type;
use App\Models\User;
use App\Models\View;
use App\Services\Location\LocationSerice;
use Exception;

class ListingApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;
    use LogsRelationships;

    protected $listingService;
    protected $permissionService;
    protected $locationService;

    /**
     * Display a listing of the resource.
     */

    public function __construct(
        ListingService $listingService,
        ListingPermissionService $permissionService,
        LocationSerice $locationService
    ) {
        $this->listingService = $listingService;
        $this->permissionService = $permissionService;
        $this->locationService = $locationService;
    }
    public function index(GetListingListRequest $request)
    {
        try {
            $request['with'] = collect($request->input('with', []))->merge(['user', 'user.entities'])->toArray();
            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);
            
            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            // Get the filters from the request
            $filters = $request->input('filters', []);
            // Define the relations and their respective fields to search in
            $relations = [
                'user' => 'uuid',
                'portals' => 'portals.id',
                'views' => 'views.id',
                'amenities' => 'uuid',
                'marketedBy' => 'uuid',
                'referredBy' => 'uuid'
            ];

            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            // Get the search query and search fields from the request
            $searchQuery = $request->input('searchTerm');
            $searchFields = ['title', 'ref_number', 'price', 'uuid', 'unit_number'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }
            $sortColumn = request()->input('sortBy', 'updated_at') ?? 'updated_at'; // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc') ?? "desc";
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $query = $query->select('listings.*')->when($request->listing_category_type, function ($q) use ($request) {
                                $typeId = Type::where('model', \App\Models\Category::class)
                                    ->where('name', $request->listing_category_type)
                                    ->first()->id ?? null;
                                $q->when($typeId, function ($q) use ($typeId) {
                                    $q->whereHas('category', function ($q) use ($typeId) {
                                        $q->where('type_id', $typeId);
                                    });
                                });
                            });
               
            if ($sortColumn === 'project') {
                $query->leftJoin('projects', 'listings.project_id', '=', 'projects.id')->orderBy('projects.name', $sortDirection);
            } elseif ($sortColumn === 'type') {
                $query->leftJoin('categories', 'listings.category_id', '=', 'categories.id')->orderBy('categories.name', $sortDirection);
            } elseif ($sortColumn === 'user') {
                $query->leftJoin('users as assigned_user', 'listings.user_id', '=', 'assigned_user.id')->orderBy('assigned_user.name', $sortDirection);
            } elseif ($sortColumn === 'updated_by') {
                $query->leftJoin('users as updater', 'listings.updated_by_id', '=', 'updater.id')->orderBy('updater.name', $sortDirection);
            } elseif ($sortColumn === 'created_by') {
                $query->leftJoin('users as creator', 'listings.created_by_id', '=', 'creator.id')->orderBy('creator.name', $sortDirection);
            } else {
                $query->orderBy($sortColumn, $sortDirection);
            }
            $listingsPaginated  = $query->paginate($perPage, ['*'], 'page', $page);

            $transformedListings = ListingListResource::collection($listingsPaginated)->toArray($request);

            $filters = $request->filters ?? [];

            if ($filters) {
                foreach ($filters as $filter) {
                    if ($filter['field'] === 'unit_number' && isset($filter['value'])) {
                        $unitNo = $filter['value'];
                        $transformedListings = collect($transformedListings)->filter(function ($listing) use ($unitNo) {
                            return strpos($listing['unit_number'], $unitNo) !== false;
                        })->values()->all();  // Reset array keys
                    }
                }
            }

            return $this->sendPaginationResponse($transformedListings, totalRecords: $listingsPaginated->total(), page: $page, perPage: $perPage);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreListingRequest $request)
    {
        try {
            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $requestData = $request->validated();
            
            if(getEntityXmlListingsFlag($entityId)){
                return $this->sendPreConditionFailResponse(message:'You cannot create the listing as XML fetching is enabled for this entity.');
            }
            $entity = Entity::find($entityId);
            if ($this->permissionService->canCreate($authUser, $requestData, $entityId)) {
                if($entity->is_profile_complete) {
                    $data = $this->listingService->create($requestData);
                    return $this->sendDataResponse(ListingViewResource::make($data), 'Listing Created successfully', status: Response::HTTP_CREATED);
                }else{
                    return $this->sendPreConditionFailResponse(message:'You cannot create the listing as entity profile is incomplete');
                }
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(GetListingRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $authUser = auth()->user();
            
            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);

            $listing = $query->where('uuid', $uuid)
                        ->when($request->with, function ($q, $with) {
                            return $q->with($with);
                        })->first();

            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            if ($this->permissionService->canView($authUser, $entityId, $listing)) {
                return $this->sendDataResponse(ListingViewResource::make($listing));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateListingRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listingToEdit = $query->where('uuid', $uuid)->first();

            // Check listing access
            if (!$listingToEdit) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            if(getEntityXmlListingsFlag($entityId)){
                return $this->sendPreConditionFailResponse(message:'You cannot update the listing as XML fetching is enabled for this entity.');
            }
            
            if ($this->permissionService->canEdit($authUser, $entityId, $listingToEdit)) {
                $data = $this->listingService->update($listingToEdit, $requestData);
                return $this->sendDataResponse(ListingViewResource::make($data), 'Listing updated successfully');
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    /**
     * updateListingStatus the specified resource in storage.
     */
    public function updateListingStatus(UpdateListingRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $listing = $this->listingService
                ->getListingsQuery($authUser, $request, $entityId)
                ->where('uuid', $uuid)
                ->first();

            // 1️⃣ Validate listing access
            if (! $listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            // 2️⃣ Check XML restriction
            if (getEntityXmlListingsFlag($entityId)) {
                return $this->sendPreConditionFailResponse(
                    message: 'You cannot update the listing as XML fetching is enabled for this entity.'
                );
            }

            // 3️⃣ Handle publish/unpublish
            $status = $requestData['status'] ?? null;

            if (!in_array($status, ['Published', 'Unpublished'])) {
                return $this->sendException(title: 'Invalid Status' ,message:'Invalid listing status provided.');
            }

            $canUpdate = match ($status) {
                'Published'   => $this->permissionService->canPublish($authUser, $entityId, $listing),
                'Unpublished' => $this->permissionService->canUnpublish($authUser, $entityId, $listing),
                default       => false,
            };

            if (! $canUpdate) {
                return $this->sendPermissionDenied();
            }

            // 4️⃣ Update and respond
            $updatedListing = $this->listingService->update($listing, $requestData);

            return $this->sendDataResponse(
                ListingViewResource::make($updatedListing),
                'Listing updated successfully'
            );

        } catch (HttpException | ValidationException $e) {
            throw $e; // Laravel will handle these normally
        } catch (\Throwable $e) {
            return $this->sendException(
                error: $e->getMessage(),
                line: $e->getLine(),
                file: $e->getFile()
            );
        }
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DeleteListingRequest $request, string $uuid)
    {
        try {
            $requestData = $request->validated();
            $authUser = auth()->user();

            $listingToDelete = Listing::where('uuid', $uuid)->first();

            // Check listing access
            if (!$listingToDelete) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            //$entityId = getAuthorizedEntityId($request, $authUser);
            $entityId =  $listingToDelete->entity_id;

            if(getEntityXmlListingsFlag($entityId)){
                return $this->sendPreConditionFailResponse(message:'You cannot delete the listing as XML fetching is enabled for this entity.');
            }
            if ($this->permissionService->canDelete($authUser, $entityId, $listingToDelete)) {
                $listingToDelete->delete();
                return $this->sendSuccessResponse(message: 'Listing Deleted Successfully');
            }
            return $this->sendPermissionDenied(title: trans('errors.Unauthorized'), message: trans('errors.You are not authorized to delete this user'));
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getListingActivityLogs(GetListingActivityLogRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);
           
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $data['uuid'])->first();
               
            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            // Check permission to note
            if (!$this->permissionService->canGetActivityLog($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }

            $logsQuery = $this->listingService->getActivityLogsQuery($listing->id);

            $logs = $logsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('note', 'ILIKE', "%$term%");
            })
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
                ->paginate($perPage, ['*'], 'page', $page);

            return $this->sendPaginationResponse($logs);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function checkListingUnitDuplication(CheckListingUnitDuplicationRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $listing = Listing::where('entity_id', $entityId)->where('unit_number', $data['unit_number'])->first();

            if($listing){
                return $this->sendDataResponse(ListingViewResource::make($listing));
            }
            return $this->sendDataResponse([]);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
    public function getListingNotes(ValidateListingEntityRequest $request)
    {
        try {
           
            $authUser = auth()->user();
            $data = $request->validated();
            
            $entityId = getAuthorizedEntityId($request, $authUser);
           
            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
           
            $listing = $query->where('uuid', $data['uuid'])->first();
           
            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            // Check permission to note
            if (!$this->permissionService->canCreateOrFetchNote($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }

            $notes = $this->listingService->getNotes($authUser, $listing->id, $entityId, $request);
            return $this->sendPaginationResponse($notes);

        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function createListingNote(StoreListingNoteRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $requestData['uuid'])->first();

            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            // Check permission to note
            if (!$this->permissionService->canCreateOrFetchNote($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }

            $note = $this->listingService->storeNote($requestData);
            return $this->sendSuccessResponse($note, message: 'Listing Note Added Successfully');
            
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
    public function getListingDocuments(ValidateListingEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $requestData['uuid'])->first();

            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }
            // Check permission to get Documents
            if (!$this->permissionService->canGetDocuments($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }

            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');

            $documentsQuery = Document::whereHas('listings', function ($q) use ($listing) {
                $q->where('listings.id', $listing->id);
            });
            $documents = $documentsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'ILIKE', "%$term%")->orWhere('description', 'ILIKE',  "%$term%");
                });
            })
                ->orderBy($sortColumn, $sortDirection)
                ->with('createdBy')
                ->latest('created_at')
                ->get();

            return $this->sendDataResponse($documents);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function deleteListingFiles(DeleteListingFileRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();

            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId); 
            $listing = $query->where('uuid', $requestData['uuid'])->first();
            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            // Permission checks based on type
            $hasPermission = match ($requestData['type']) {
                Type::FLOOR_PLAN => $this->permissionService->canDeleteFloorPlans($authUser, $entityId, $listing),
                Type::DOCUMENT => $this->permissionService->canDeleteDocuments($authUser, $entityId, $listing),
                Type::IMAGE => $this->permissionService->canDeleteGallery($authUser, $entityId, $listing),
                default => false,
            };

            if (!$hasPermission) {
                return $this->sendPermissionDenied();
            }
            $this->listingService->deleteListingFiles($listing, $request);
            return $this->sendSuccessResponse('Success', 'Listing File deleted successfully');

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
    public function updateListingFiles(UpdateListingFileRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();

            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);            
            $listing = $query->where('uuid', $requestData['uuid'])->first();
            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            // Check permission to edit gallery
            if (!$this->permissionService->canEditGallery($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }
           
            $this->listingService->updateListingFiles($listing, $request);
            return $this->sendSuccessResponse('Sucesss','Listing Media Updated Successfully');    
            
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function addListingFiles(AddListingFileRequest $request)
    {
        try {
            $requestData = $request->validated();
            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);            

            $listing = $query->where('uuid', $requestData['uuid'])->first();

            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }
           
            // Permission checks based on type
            $hasPermission = match ($requestData['type']) {
                Type::FLOOR_PLAN => $this->permissionService->canAddFloorPlans($authUser, $entityId, $listing),
                Type::DOCUMENT => $this->permissionService->canAddDocuments($authUser, $entityId, $listing),
                Type::IMAGE => $this->permissionService->canAddGallery($authUser, $entityId, $listing),
                default => false,
            };

            if (!$hasPermission) {
                return $this->sendPermissionDenied();
            }
            
            $filesData = $this->listingService->addListingFiles($listing, $request);
            return $this->sendDataResponse($filesData, 'Listing File added successfully', status: Response::HTTP_CREATED);
            
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getListingStatusHistory(ValidateListingEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $requestData['uuid'])->first();

            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied('Listing not found or access denied.');
            }

            // Check permission to view status history
            if (!$this->permissionService->canGetStatusHistory($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }

            // Fetch and return data
            $data = $this->listingService->getStatusHistory($listing->id, $request);
            return $this->sendPaginationResponse($data);
            
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getListingUserHistory(ValidateListingEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $requestData['uuid'])->first();

            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied();
            }

            // Check permission to view user history
            if (!$this->permissionService->canGetUserHistory($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }
            $data = $this->listingService->getUserHistory($listing->id, $request);
            return $this->sendPaginationResponse($data);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
   
    public function getListingFloorplans(ValidateListingEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $requestData['uuid'])->first();
            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied();
            }

            // Check permission to fetch floorplan
            if (!$this->permissionService->canGetFloorplans($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }
            $listing = $query->where('uuid', $requestData['uuid'])->firstOrFail();
            return $this->sendDataResponse($listing->floorPlans);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getListingGallery(ValidateListingEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $requestData['uuid'])->first();
            // Check listing access
            if (!$listing) {
                return $this->sendPermissionDenied();
            }

            // Check permission to fetch gallery
            if (!$this->permissionService->canGetGallery($authUser, $entityId, $listing)) {
                return $this->sendPermissionDenied();
            }

            $listing = $query->where('uuid', $request->uuid)->firstOrFail();
            return $this->sendDataResponse($listing->gallery);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function findPropertyFinderLocation(Request $request)
    {
        try {
            $requestData = $request->validate([
                'listing_uuid' => 'required|string',
            ]);
            $uuid = $request->listing_uuid;
            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);
            $data = $query
                ->with('location')
                ->where('uuid', $uuid)
                ->firstOrFail();

            if ($data) {
                $locationInfo = $this->locationService->processLocation($data['location'] ?? []);
                $location['location_missmatch'] = $locationInfo['mismatches'] ?? [];
                $location['location_ajax'] = $locationInfo['ajax_response'] ?? [];
                $location['listing_actual_location'] = $data['location'] ?? [];
                return $this->sendDataResponse($location);
            } else {
                return $this->sendException(message: trans('errors.Listing not found'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
/*
public function updateListingDocuments(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:listings,uuid',
                'documents' => 'required|array',
                'with' => 'nullable|array'
            ]);

            $listing = Listing::where('uuid', $data['uuid'])->firstOrFail();

            if ($this->permissionService->canEdit($authUser, $listing)) {
                $documentChanges = [];

                foreach ($request->documents as $document) {
                    $documentObj = Document::where('uuid', $document['uuid'])->firstOrFail();

                    // Prepare changes to be recorded for approval
                    $changes = [
                        'name' => [
                            'old' => $documentObj->name,
                            'new' => $document['name']
                        ],
                        'description' => [
                            'old' => $documentObj->description,
                            'new' => $document['description']
                        ],
                        'expiry_date' => [
                            'old' => $documentObj->expiry_date,
                            'new' => $document['expiry_date']
                        ],
                        'password' => [
                            'old' => $documentObj->password,
                            'new' => $document['password']
                        ],
                        'type_id' => [
                            'old' => $documentObj->type_id,
                            'new' => $document['type_id']
                        ]
                    ];

                    $documentChanges[] = [
                        'document_id' => $documentObj->id,
                        'changes' => $changes
                    ];
                }
                $isLive = in_array($listing->status, ["Published", "Unpublished Pending"]);
                // Check if approval is required
                if ($isLive && !$authUser->hasPermissionTo('Listings Publish')) {
                    // Add the document changes to the approval table
                    $approvalData = [
                        'relation_data' => [
                            'document_changes' => $documentChanges
                        ]
                    ];

                    updateOrCreateApproval(
                        $listing->id,
                        Listing::class,
                        $authUser->id,
                        $approvalData
                    );

                    // Optionally, change the listing status to pending
                    $listing->update(['changes_pending' => true]);

                    return $this->sendSuccessResponse(message: trans('messages.Listing document changes submitted for approval.'));
                } else {
                    // Apply the changes directly
                    foreach ($documentChanges as $change) {
                        $documentObj = Document::find($change['document_id']);
                        $documentObj->update([
                            'name' => $change['changes']['name']['new'],
                            'description' => $change['changes']['description']['new'],
                            'expiry_date' => $change['changes']['expiry_date']['new'],
                            'password' => $change['changes']['password']['new'],
                            'type_id' => $change['changes']['type_id']['new'],
                        ]);
                    }

                    return $this->sendSuccessResponse(trans('messages.Listing Document Updated Successfully'));
                }
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    protected function saveMedia($mediaFiles, $type)
    {
        $authUser = auth()->user();
        $mediaIds = array();
        foreach ($mediaFiles as $file) {
            if ($type == "Image") {
                $media = Media::create([
                    'name' => $file['name'] ?? null,
                    'full_path' => $file['full_path'] ?? null,
                    'thumbnail_path' => $file['thumbnail_path'] ?? null,
                    'original_path' => $file['original_path'] ?? null,
                    'description' => $file['description'],
                    'expiry_date' => $file['expiry_date'] ?? null,
                    'type_id' => $file['type_id'] ?? null,
                    'user_id' => $authUser->id,
                ]);
            } elseif ($type = "Document") {
                $media = Document::create([
                    'name' => $file['name'] ?? null,
                    'full_path' => $file['full_path'] ?? null,
                    'thumbnail_path' => $file['thumbnail_path'] ?? null,
                    'original_path' => $file['original_path'] ?? null,
                    'description' => $file['description'],
                    'password' => $file['password'],
                    'expiry_date' => $file['expiry_date'] ?? null,
                    'type_id' => $file['type_id'] ?? null,
                    'user_id' => $authUser->id,
                ]);
            } elseif ($type == "Floor Plan") {
                $media = Media::create([
                    'name' => $file['name'] ?? null,
                    'full_path' => $file['full_path'] ?? null,
                    'thumbnail_path' => $file['thumbnail_path'] ?? null,
                    'original_path' => $file['original_path'] ?? null,
                    'description' => $file['description'],
                    'expiry_date' => $file['expiry_date'] ?? null,
                    'type_id' => $file['type_id'] ?? null,
                    'user_id' => $authUser->id,
                ]);
            }

            $mediaIds[] = $media->id;
        }

        return $mediaIds;
    }
    public function getListingMedia(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:listings,uuid',
                'type_id' => 'nullable|exists:types,id',
                'term' => 'nullable|string',
                'with' => 'nullable|array'
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = $this->listingService->getListingsQuery($authUser, $data);
            $listing = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (!$listing) {
                return $this->sendPermissionDenied();
            }

            $mediaQuery = Media::whereHas('listings', function ($q) use ($listing) {
                $q->where('listings.id', $listing->id);
            });
            $media = $mediaQuery
                ->when($data['type_id'] ?? null, function ($query, $type_id) {
                    $query->where('type_id', $type_id);
                })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('title', 'ILIKE', "%$term%");
                })
                ->with('type', 'createdBy', 'updatedBy')
                ->orderBy('display_order', 'asc')
                ->get();
            return $this->sendDataResponse($media);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getListingApprovals(Request $request)
    {
        try {
            $data = $request->validate([
                'uuid' => 'required|exists:listings,uuid',
                'with' => 'nullable|array',
                'user_uuid' => 'nullable|exists:users,uuid'
            ]);
            $with = $data['with'] ?? [];
            $authUser = auth()->user();
            $listing = Listing::where('uuid', $data['uuid'])->when($with, function ($q) use ($with) {
                $q->with($with);
            })->firstOrFail();

            $canEdit = $this->listingService->canEditListing($authUser, $listing);
            if ($canEdit) {
                $user = null;
                if ($request->user_uuid && (!$authUser->hasPermissionTo('Listings Approve'))) {
                    $user = User::where('uuid', $request->user_uuid)->first();
                }
                $approvals = Approval::where('approvalable_id', $listing->id)
                    ->where('approvalable_type', Listing::class)
                    ->when($user, function ($q, $user) {
                        $q->where('created_by_id', $user->id);
                    })
                    ->where('state', 'pending')
                    ->first();
                return $this->sendDataResponse($approvals);
            } else {
                return $this->sendException(message: trans('errors.Listing not found'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function approveListing(Request $request)
    {
        try {
            $data = $request->validate([
                'uuid' => 'required|exists:listings,uuid',
                'with' => 'nullable|array',
                'action' => 'required|in:Approve,Refuse',
                'approval_keys' => 'nullable|array'
            ]);

            $with = $data['with'] ?? [];
            $approvalKeys = $data['approval_keys'] ?? [];  // Get approval keys from the request
            $authUser = auth()->user();

            $listing = Listing::where('uuid', $data['uuid'])->when($with, function ($q) use ($with) {
                $q->with($with);
            })->firstOrFail();

            $canEdit = $this->listingService->canEditListing($authUser, $listing);
            $fillableFields = (new Listing)->getFillable();
            $filteredData = [];

            if ($canEdit && $authUser->hasPermissionTo('Listings Approve')) {
                $approvals = Approval::where('approvalable_id', $listing->id)
                    ->where('approvalable_type', Listing::class)
                    ->where('state', 'pending')
                    ->get();

                foreach ($approvals as $approval) {
                    if ($request->action == 'Refuse') {
                        $transformedAttributes = [];

                        foreach ($approval->new_data as $key => $value) {
                            if (is_array($value) && isset($value['value'])) {
                                // Extract the 'name' field for logging
                                $transformedAttributes[$key] = $value['value'];
                            } else {
                                // If not an array, or no 'name', use the value directly
                                $transformedAttributes[$key] = $value;
                            }
                        }

                        $transformedRelations = [];

                        foreach ($approval->relation_data as $key => $relation) {
                            if (is_array($relation) && isset($relation['value'])) {
                                // Extract the 'name' field for relations
                                $transformedRelations[$key] = $relation['value'];
                            } else {
                                $transformedRelations[$key] = $relation;
                            }
                        }

                        $transformedOriginalData = [];

                        foreach ($approval->original_data as $key => $data) {
                            if (is_array($data) && isset($data['value'])) {
                                // Extract the 'name' field for relations
                                $transformedOriginalData[$key] = $data['value'];
                            } else {
                                $transformedOriginalData[$key] = $data;
                            }
                        }
                        activity()
                            ->performedOn($listing)
                            ->causedBy($authUser)
                            ->withProperties([
                                'old' => $transformedOriginalData ?? [], // Ensure original_data is an array
                                'attributes' => array_merge($transformedAttributes, $transformedRelations), // Merge transformed attributes and relations
                            ])
                            ->log('Listing changes refused.');

                        // Mark the approval as refused
                        $approval->update([
                            'state' => 'refused',
                            'approved_by_id' => $authUser->id,
                        ]);
                        return $this->sendSuccessResponse(message: trans('messages.Listing changes refused'));
                    } else {
                        // Apply the changes from new_data only if the key is in approval_keys
                        if ($approval->new_data) {
                            foreach ((array) $approval->new_data as $key => $value) {
                                if (in_array($key, $fillableFields) && (in_array($key, $approvalKeys))) {
                                    if (is_array($value) && isset($value['id'])) {
                                        $filteredData[$key] = $value['id'];
                                    } else {
                                        $filteredData[$key] = $value;
                                    }
                                }
                            }

                            if (in_array('status', $approvalKeys) && $listing->status == "Pending") {
                                $filteredData['status'] = 'Published';
                            }
                            $filteredData['changes_pending'] = false;
                            if (!empty($filteredData)) {
                                DB::table('listings')
                                    ->where('id', $listing->id)
                                    ->update($filteredData);
                            }
                        }

                        // Apply changes for relations if any
                        if ($approval->relation_data) {
                            foreach ($approval->relation_data as $relation => $changes) {
                                if ($relation === 'media_to_remove' && in_array('media', $approvalKeys)) {
                                    foreach ($changes as $media) {
                                        $listing->media()->detach([$media['id']]);
                                        $mediaObj = Media::find($media['id']);
                                        if ($mediaObj) {
                                            $mediaObj->delete();
                                        }
                                    }
                                } elseif ($relation === 'documents_to_remove' && in_array('documents', $approvalKeys)) {
                                    foreach ($changes as $document) {
                                        $listing->documents()->detach([$document['id']]);
                                        $documentObj = Document::find($document['id']);
                                        if ($documentObj) {
                                            $documentObj->delete();
                                        }
                                    }
                                } elseif (isset($changes['new']) && in_array($relation, $approvalKeys)) {
                                    $relationMethod = $listing->$relation();
                                    $relationModel = $relationMethod->getRelated();

                                    $relationIds = $relationModel::whereIn('name', $changes['new'])->pluck('id')->toArray();
                                    $listing->$relation()->sync($relationIds);
                                } elseif ($relation === 'media_changes' && in_array('media', $approvalKeys)) {
                                    foreach ($changes as $mediaChange) {
                                        $mediaObj = Media::find($mediaChange['media_id']);
                                        if ($mediaObj) {
                                            $mediaObj->update([
                                                'display_order' => $mediaChange['changes']['display_order']['new'],
                                                'title' => $mediaChange['changes']['title']['new'] ?? $mediaObj->title,
                                            ]);
                                        }
                                    }
                                } elseif ($relation === 'document_changes' && in_array('documents', $approvalKeys)) {
                                    foreach ($changes as $documentChange) {
                                        $documentObj = Document::find($documentChange['document_id']);
                                        $documentObj->update([
                                            'name' => $documentChange['changes']['name']['new'],
                                            'description' => $documentChange['changes']['description']['new'],
                                            'expiry_date' => $documentChange['changes']['expiry_date']['new'],
                                            'password' => $documentChange['changes']['password']['new'],
                                            'type_id' => $documentChange['changes']['type_id']['new'],
                                        ]);
                                    }
                                }
                            }
                        }
                    }

                    // Apply changes for media_data if any
                    if (in_array('media', $approvalKeys) && $approval->media_data) {
                        foreach ($approval->media_data as $media) {
                            $mediaRecord = Media::create(array_merge($media, ['user_id' => $authUser->id]));
                            $listing->media()->attach($mediaRecord->id);
                        }
                    }
                    $documentFillable = (new Document())->getFillable();
                    // Apply changes for documents_data if any
                    if (in_array('documents', $approvalKeys) && $approval->documents_data) {
                        foreach ($approval->documents_data as $document) {
                            // Using the db method because I want to put the created_by_id of the person who created approval
                            $document['uuid'] = Str::uuid();
                            $filteredDocument = array_intersect_key($document, array_flip($documentFillable));

                            $documentId = DB::table('documents')->insertGetId(array_merge($filteredDocument, ['created_by_id' => $approval->created_by_id]));
                            $listing->documents()->attach($documentId);
                        }
                    }

                    // Log the activity for each approval applied
                    $transformedAttributes = [];

                    foreach ($approval->new_data as $key => $value) {
                        if (is_array($value) && isset($value['value'])) {
                            // Extract the 'name' field for logging
                            $transformedAttributes[$key] = $value['value'];
                        } else {
                            // If not an array, or no 'name', use the value directly
                            $transformedAttributes[$key] = $value;
                        }
                    }

                    $transformedRelations = [];

                    foreach ($approval->relation_data as $key => $relation) {
                        if (is_array($relation) && isset($relation['value'])) {
                            // Extract the 'name' field for relations
                            $transformedRelations[$key] = $relation['value'];
                        } else {
                            $transformedRelations[$key] = $relation;
                        }
                    }

                    $transformedOriginalData = [];

                    foreach ($approval->original_data as $key => $data) {
                        if (is_array($data) && isset($data['value'])) {
                            // Extract the 'name' field for relations
                            $transformedOriginalData[$key] = $data['value'];
                        } else {
                            $transformedOriginalData[$key] = $data;
                        }
                    }
                    //Mark the approval as approved
                    $approval->update([
                        'state' => 'approved',
                        'approved_by_id' => $authUser->id,
                    ]);
                    activity()
                        ->performedOn($listing)
                        ->causedBy($authUser)
                        ->withProperties([
                            'old' => $transformedOriginalData,
                            'attributes' => array_merge($transformedRelations ?? [], $transformedAttributes ?? [])
                        ])
                        ->log('Listing changes approved by ' . $authUser->name . '.');
                }

                return $this->sendSuccessResponse(message: trans('messages.Listing approved successfully.'));
            } else {
                return $this->sendException(message: trans('errors.Listing not found or permission denied'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
 

    public function assignBulkListings()
    {
        $data = request()->validate([
            'user_uuid' => 'nullable|exists:users,uuid',
            'marketed_by_uuid' => 'nullable|exists:users,uuid',
            'referred_by_uuid' => 'nullable|exists:users,uuid',
            'listings' => 'required|array',
            'listings.*' => 'exists:listings,uuid',
            'entity_id' => 'required|integer|exists:entities,id',
        ]);

        try {
            $authUser = auth()->user();

            $userToAssign = $data['user_uuid'] ? User::where('uuid', $data['user_uuid'])->first() : null;
            $marketedByUser = $data['marketed_by_uuid'] ? User::where('uuid', $data['marketed_by_uuid'])->first() : null;
            $referredByUser = $data['referred_by_uuid'] ? User::where('uuid', $data['referred_by_uuid'])->first() : null;

            $listings = Listing::whereIn('uuid', $data['listings'])->get();

            // Check if the user has permission to update all listings
            foreach ($listings as $listing) {
                // Check if the user has permission to edit this listing
                if (!$this->listingService->canEditListing($authUser, $listing)) {
                    return $this->sendException(
                        title: trans('errors.Unauthorized'),
                        message: trans("errors.You don't have permission to update listing") . " $listing->reference_number",
                        status: 403
                    );
                }
            }

            // Update the listings
            foreach ($listings as $listing) {
                if ($userToAssign) {
                    $listing->user_id = $userToAssign->id;
                }

                if ($marketedByUser) {
                    $listing->marketed_by_id = $marketedByUser->id;
                }

                if ($referredByUser) {
                    $listing->referred_by_id = $referredByUser->id;
                }

                $listing->save();
            }

            return $this->sendSuccessResponse(message: trans('messages.Listings updated successfully'));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function downloadBulkOriginalImages(Request $request)
    {
        $request->validate([
            'uuid' => 'required|exists:listings,uuid',
        ]);
        $listing = Listing::where('uuid', $request->uuid)->first();
        $mediaFiles = $listing->photos;
        $zip = new \ZipArchive();
        $zipName = 'Original_Property_images_' . $listing->id . '.zip';
        $zipPath = public_path('app/' . $zipName);
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            foreach ($mediaFiles as $media) {
                if (!empty($media) && !isset($media['error'])) {
                    $fileName = basename($media->original_path);

                    if ($media->original_path) {
                        try {
                            $fileContent = file_get_contents($media->original_path);
                        } catch (\Throwable $th) {
                            continue;
                        }
                    }
                    if (isset($fileContent)) {
                        $zip->addFromString($fileName, $fileContent);
                    }
                }
            }
            $zip->close();
            return response()->json(['message' => 'Zip file created successfully.', 'downloadUrl' => 'app/' . $zipName, 'zipName' => $zipName]);
        } else {
            return response()->json(['message' => 'Failed to create zip file.'], 500);
        }
    }

    public function downloadBulkWatermarkImages(Request $request)
    {
        $request->validate([
            'uuid' => 'required|exists:listings,uuid',
        ]);
        $listing = Listing::where('uuid', $request->uuid)->first();
        $mediaFiles = $listing->photos;
        $zip = new \ZipArchive();
        $zipName = 'Original_Property_images_' . $listing->id . '.zip';
        $zipPath = public_path('app/' . $zipName);
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            foreach ($mediaFiles as $media) {
                if (!empty($media) && !isset($media['error'])) {
                    $fileName = basename($media->original_path);

                    if ($media->original_path) {
                        try {
                            $fileContent = file_get_contents($media->original_path);
                        } catch (\Throwable $th) {
                            continue;
                        }
                    }
                    if (isset($fileContent)) {
                        $zip->addFromString($fileName, $fileContent);
                    }
                }
            }
            $zip->close();
            return response()->json(['message' => 'Zip file created successfully.', 'downloadUrl' => 'app/' . $zipName, 'zipName' => $zipName]);
        } else {
            return response()->json(['message' => 'Failed to create zip file.'], 500);
        }
    }
    
    public function getListingRelistRequests(Request $request)
    {
        try {
            $requestData = $request->validate([
                'with' => 'nullable|array',
                'listing_uuid' => 'required|string',
            ]);
            $uuid = $request->listing_uuid;
            $authUser = auth()->user();
            $query = $this->listingService->getListingsQuery($authUser, $requestData);
            $data = $query
                ->where('uuid', $uuid)
                ->firstOrFail();

            if ($data) {
                $requests = ListingRelist::with('user')->where('listing_id', $data->id)->get();

                return $this->sendDataResponse($requests);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
    public function requestRelistListing(Request $request)
    {
        try {
            $request->validate([
                'uuid' => 'required|exists:listings,uuid',
                'reason' => 'required|string',
            ]);
            $authUser = auth()->user();
            $listingToEdit = Listing::where('uuid', $request->uuid)->firstOrFail();

            $relistRequest = ListingRelist::where('listing_id', $listingToEdit->id)->where('status', 'pending')->first();
            if ($relistRequest) {
                return $this->sendException(error: 'Relist request already exists for this listing', status: 422);
            }

            if ($this->listingService->canEditListing($authUser, $listingToEdit)) {
                $relistStatus = 'pending';
                $approvedById = null;
                if ($authUser->hasPermissionTo('Listings Relist') && false) {
                    $category = Category::where('id', $listingToEdit->category_id)->with('type')->first();
                    $prefix = Listing::getPrefix($listingToEdit->purpose, $category?->type?->name);
                    $number = Listing::getNextNumberForPrefix($prefix);
                    $listingToEdit->ref_number = $prefix . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);

                    $listingToEdit->save();


                    $relistStatus = 'approved';
                    $approvedById = $authUser->id;
                }

                ListingRelist::create([
                    'listing_id' => $listingToEdit->id,
                    'reason' => $request->reason,
                    'user_id' => $authUser->id,
                    'approved_by' => $approvedById,
                    'status' => $relistStatus,
                ]);

                return $this->sendSuccessResponse(message: trans('messages.Listing Updated Successfully'));
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    

    public function approveRelistRequest(Request $request)
    {
        try {
            $request->validate([
                'uuid' => 'required|exists:listings,uuid',
                'action' => 'required|in:Approve,Refuse',
                'refuse_reason' => 'nullable|string',
            ]);
            $authUser = auth()->user();
            $listingToEdit = Listing::where('uuid', $request->uuid)->firstOrFail();
            $relistRequest = ListingRelist::where('listing_id', $listingToEdit->id)->where('status', 'pending')->first();
            if ($this->listingService->canEditListing($authUser, $listingToEdit) && $authUser->hasPermissionTo('Listings Relist')) {
                if ($request->action == 'Approve') {
                    $category = Category::where('id', $listingToEdit->category_id)->with('type')->first();
                    $prefix = Listing::getPrefix($listingToEdit->purpose, $category?->type?->name);
                    $number = Listing::getNextNumberForPrefix($prefix);
                    $listingToEdit->ref_number = $prefix . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);

                    $listingToEdit->save();

                    $relistRequest->update([
                        'status' => 'approved',
                        'approved_by' => $authUser->id,
                    ]);
                } else {
                    $relistRequest->update([
                        'status' => 'refused',
                        'refuse_reason' => $request->refuse_reason,
                        'approved_by' => $authUser->id,
                    ]);
                }
                return $this->sendSuccessResponse(message: trans('messages.Listing Relisted Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
        public function findPropertyFinderLocation(Request $request)
    {
        try {
            $requestData = $request->validate([
                'listing_uuid' => 'required|string',
            ]);
            $uuid = $request->listing_uuid;
            $authUser = auth()->user();

            $query = $this->listingService->getListingsQuery($authUser, $requestData);
            $data = $query
                ->with('location')
                ->where('uuid', $uuid)
                ->firstOrFail();

            if ($data) {
                $locationInfo = $this->locationService->processLocation($data['location'] ?? []);
                $location['location_missmatch'] = $locationInfo['mismatches'] ?? [];
                $location['location_ajax'] = $locationInfo['ajax_response'] ?? [];
                $location['listing_actual_location'] = $data['location'] ?? [];
                return $this->sendDataResponse($location);
            } else {
                return $this->sendException(message: trans('errors.Listing not found'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
    public function edit(Request $request, $uuid)
    {
        try {
            $requestData = $request->validate([
                'with' => 'nullable|array',
            ]);
            $authUser = auth()->user();
            $query = $this->listingService->getListingsQuery($authUser, $requestData);
            $listing = $query
                ->where('uuid', $uuid)
                ->firstOrFail();
            $canEdit = $this->listingService->canEditListing($authUser, $listing);
            if ($canEdit) {
                return $this->sendDataResponse(ListingViewResource::make($listing));
            } else {
                return $this->sendException(message: trans('errors.Listing not found'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getListingNotes(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:listings,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->listingViewPermission->getListingsQuery($authUser, $entity->id);
            $listing = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($listing)) {
                return $this->sendPermissionDenied();
            }
            $sortColumn = request()->input('sortBy', 'created_at') ?? 'created_at'; // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc') ?? 'desc';

            $notesQuery = $this->listingViewPermission->getNotesQuery($authUser, $entity->id, $listing->id);

            $notes = $notesQuery->when($request->searchTerm, function ($q, $term) {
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
    public function getListingNotifications(Request $request)
    {
        try {
            $authUser = auth()->user();
            $request->validate([
                'listing_uuid' => 'required|exists:listings,uuid',
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $listing = Listing::where('uuid', $request->listing_uuid)->firstOrFail();
            if (!$this->listingService->canEditListing($authUser, $listing)) {
                return $this->sendPermissionDenied();
            }
            $notifications = Notification::where('model_id', $listing->id)->where('model_type', Listing::class)
                ->latest()
                ->with('createdBy', 'sentTo')
                ->paginate($perPage, ['*'], 'page', $page);
            return $this->sendPaginationResponse($notifications, totalRecords: $notifications->total(), page: $page, perPage: $perPage);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
            public function duplicateListing(Request $request)
    {
        $request->validate([
            'uuid' => 'required|exists:listings,uuid',
            'purpose' => 'required|string|in:Rent,Sale',
            'copy_images' => 'nullable',
            'duplicate_user_id' => 'required|exists:users,id',
        ]);

        DB::beginTransaction();
        try {


            $oldListing = Listing::where('uuid', $request->uuid)->first();
            $copyFrom = $oldListing->id;
            $features = ListingAmenity::where("listing_id", $copyFrom)->get()->toArray();
            $notes = ListingNote::where("listing_id", $copyFrom)->get()->toArray();
            $portals = ListingPortal::where("listing_id", $copyFrom)->get()->toArray();
            $old_ref_no = $oldListing["ref_number"];
            $oldProperty = $oldListing->toArray();
            $oldProperty["purpose"] = $request->purpose;

            $oldProperty["status"] = 'Draft';
            $oldProperty["state"] = 'Live';
            $oldProperty["unit_number"] = null;
            $oldProperty["title_deed_number"] = null;
            $oldProperty["contract_start_date"] = null;
            $oldProperty["contract_end_date"] = null;
            $oldProperty["user_id"] = $request->duplicate_user_id;
            $oldProperty["marketed_by_id"] = $request->duplicate_user_id;
            $oldProperty["contact_id"] = null;

            $listing = Listing::create($oldProperty);

            if ($request->boolean("copy_images")) {

                $photos = Media::whereHas('listings', function ($q) use ($copyFrom) {
                    $q->where('listings.id', $copyFrom);
                })->get()->toArray();
                foreach ($photos ?? [] as $photo) {
                    $photo["listing_id"] = $listing->id;
                    $path = 'upload/listings';
                    $watermarkImage = Setting::get('watermarkUrl') ?? null;
                    $watermarkPosition = Setting::get('watermark_position') ?? "top-right";
                    $data = $this->saveImageFromUrl($photo['original_path'], $path, $photo['name'], thumbnail: true, watermark: $watermarkImage, watermarkPosition: $watermarkPosition);
                    if (isset($data['files'])) {
                        $fileData['full_path'] = $data['files']['watermark'] ?? $data['files']['original'];
                        $fileData['thumbnail_path'] = $data['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $data['files']['original'] ?? null;
                        $fileData['name'] = $photo['name'];
                        $fileData['display_order'] = $photo['display_order'];
                        $fileData['type_id'] = $photo['type_id'];
                        $fileData['user_id'] = auth()->id();
                        $media = Media::create($fileData);
                        $listing->media()->attach($media->id);
                    }
                }
            }
            foreach ($features ?? [] as $feature) {
                $feature["listing_id"] = $listing->id;
                ListingAmenity::create($feature);
            }
            if ($request->duplication_reason != 'Copy Content Only') {
                foreach ($portals ?? [] as $portal) {
                    $portal["listing_id"] = $listing->id;
                    unset($portal["id"]);
                    ListingPortal::create($portal);
                }
            }

            $reasons = ['Relist (Agent Request)', 'Relist (Older than 3 months)', 'Offline in PF', 'Offline in Bayut / Dubizzle'];
            if (isset($request->duplication_reason) && in_array($request->duplication_reason, $reasons)) {

                $notes = Note::whereHas('listing', function ($q) use ($copyFrom) {
                    $q->where('listings.id', $copyFrom);
                })->toArray();
                foreach ($notes as $note) {
                    $note['created_by_id'] = auth()->id();
                    $newNote = Note::create($note);
                    $listing->notes()->attach($newNote->id);
                }
            }
            $note = new \App\Models\Note();
            $note->note = 'Listing created as copy of ' . $old_ref_no . ' with reason: ' . $request->duplication_reason;
            $note->created_by_id = auth()->id();
            $note->save();
            $listing->notes()->attach($note->id);

            DB::commit();
            $result = array('status' => '1', 'msg' => 'Listing duplicated successfully');
            return json_encode($result);
        } catch (\Exception $exception) {
            DB::rollBack();
            // dd($exception);
            $result = array('status' => '0', 'msg' => 'Something went wrong!!', "error" => $exception->getMessage(), "line" => $exception->getLine());
            // Return 500 server error
            return response()->json($result, 500);
            // $result = array('status' => '0', 'msg' => $exception->getMessage());
        }
        return json_encode($result);
    }
    
    public function checkListingDuplicate(Request $request)
    {
        try {
            $request->validate([
                'unit_number' => 'required|string',
                'location_id' => 'required|integer',
                'purpose' => 'required|string',
                'exclude_listing_uuid' => 'nullable',
            ]);

            $normalizedUnitNumber = strtolower(trim($request->unit_number));

            $query = Listing::with([
                'user:id,name,email',
                'location:id,name,full_path,alias_full_path'
            ])
                ->where('location_id', $request->location_id)
                ->where('purpose', $request->purpose)
                ->whereRaw("LOWER(TRIM(unit_number)) = ?", [$normalizedUnitNumber]);

            if ($request->filled('exclude_listing_uuid')) {
                $query->where('uuid', '!=', $request->exclude_listing_uuid);
            }

            $duplicates = $query->get(['id', 'ref_number', 'user_id', 'location_id']);

            return response()->json([
                'duplicate' => $duplicates->isNotEmpty(),
                'matches' => $duplicates,
            ]);
        } catch (\Exception $e) {
            Log::error('Error checking duplicate listing: ' . $e->getMessage());

            return response()->json([
                'error' => 'Something went wrong while checking for duplicate listing.',
            ], 500);
        }
    }

    public function requestListingProduct(Request $request)
    {
        $validator = $request->validate([
            'listing_uuid'   => 'required|exists:listings,uuid',
            'portal_id'    => 'required|exists:portals,id',
            'product_name' => 'required|string|max:255',
            'request_note' => 'nullable|string',
        ]);

        try {

            $authUser = auth()->user();
            $listing = Listing::where('uuid', $request->listing_uuid)->firstOrFail();

            if (!$this->listingService->canEditListing($authUser, $listing)) {
                return $this->sendPermissionDenied();
            }
            $requestData = [
                'listing_id'      => $listing->id,
                'portal_id'       => $request->portal_id,
                'product_name'    => $request->product_name,
                'request_note'    => $request->request_note,
                'status'          => 'pending',
                'requested_by_id' => $authUser->id,
            ];

            $productRequest = ListingPortalRequest::create($requestData);

            return $this->sendSuccessResponse(message: 'Product request submitted successfully');
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to submit product request.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getListingProductRequests(Request $request)
    {
        try {
            $request->validate([
                'listing_uuid' => 'required|exists:listings,uuid',
                'status' => 'nullable',
            ]);
            $authUser = auth()->user();
            $listing = Listing::where('uuid', $request->listing_uuid)->firstOrFail();

            if (!$authUser->hasPermissionTo('Listings Product Requests')) {
                return $this->sendPermissionDenied();
            }
            $productRequests = ListingPortalRequest::with([
                'portal',
                'requestedBy',
                'approvedBy',
                'rejectedBy',
            ])
                ->where('listing_id', $listing->id)
                ->when($request->status, function ($query) use ($request) {
                    $query->where('status', $request->status);
                })
                ->orderByDesc('created_at')
                ->get();

            return $this->sendDataResponse($productRequests);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => 'Failed to retrieve product requests.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function handleListingProductRequest(Request $request)
    {
        try {
            $data = $request->validate([
                'listing_portal_request_id' => 'required|exists:listing_portal_requests,id',
                'action' => 'required|in:approve,reject',
                'response_note' => 'nullable|string',
            ]);
            $authUser = auth()->user();

            $productRequest = ListingPortalRequest::findOrFail($data['listing_portal_request_id']);
            $listing = Listing::findOrFail($productRequest->listing_id);

            if (! $this->listingService->canEditListing($authUser, $listing) && ! $authUser->hasPermissionTo('Listings Product Requests Approve')) {
                return $this->sendPermissionDenied();
            }


            if ($productRequest->status !== 'pending') {
                return response()->json([
                    'error' => 'This request has already been processed.'
                ], 400);
            }

            $productRequest->response_note = $data['response_note'] ?? null;

            if ($data['action'] === 'approve') {
                $productRequest->status = 'approved';
                $productRequest->approved_by_id = Auth::id();
                $productRequest->approved_at = now();
            } else {
                $productRequest->status = 'rejected';
                $productRequest->rejected_by_id = Auth::id();
                $productRequest->rejected_at = now();
            }

            $productRequest->save();
            return $this->sendSuccessResponse(message: 'Product request ' . $data['action'] . 'd successfully');
        } catch (\Exception $e) {
            return $this->sendException(error: $e->getMessage(), line: $e->getLine(), file: $e->getFile());
        }
    }
    */
}
