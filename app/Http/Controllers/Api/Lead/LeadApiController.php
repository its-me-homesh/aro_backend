<?php

namespace App\Http\Controllers\Api\Lead;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Str;

// Requests
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Lead\GetLeadRequest;
use App\Http\Requests\Lead\Events\StoreLeadEventRequest;
use App\Http\Requests\Lead\Events\GetLeadEventRequest;
use App\Http\Requests\Lead\StoreLeadRequest;
use App\Http\Requests\Lead\UpdateLeadRequest;
use App\Http\Requests\Upload\UploadImageRequest;
use App\Http\Requests\Lead\StoreLeadNoteRequest;
use App\Http\Requests\Lead\ValidateLeadEntityRequest;
use App\Http\Requests\Lead\DeleteLeadRequest;
use App\Http\Requests\Lead\Preference\StoreLeadPreferenceRequest;
use App\Http\Requests\Lead\Preference\DeleteLeadPreferenceRequest;
use App\Http\Requests\Lead\GetLeadActivityLogRequest;

// Traits
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;

// Resource
use App\Http\Resources\Lead\LeadEditResource;
use App\Http\Resources\Lead\LeadListResource;
use App\Http\Resources\Lead\LeadViewResource;
use App\Http\Resources\Listing\ListingListResource;
use App\Http\Resources\Lead\LeadPreferenceResource;
use App\Http\Resources\Location\LocationMiniResource;
use App\Http\Resources\User\UserMiniResource;

// Services
use App\Services\Common\UserQueryByType;
use App\Services\Lead\LeadAdvanceFilterPermission;
use App\Services\Lead\LeadPermissionService;
use App\Services\Lead\LeadService;

// Models

use App\Models\Lead;
use App\Models\LeadPreference;
use App\Models\Listing;
use App\Models\Event;
use App\Models\Type;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class LeadApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $leadService;
    protected $permissionService;

    protected $leadDeletePermission;
    protected $leadAdvanceFilterPermission;
    protected $getUserQueryByType;

    public function __construct(
        LeadService $leadService,
        LeadPermissionService $permissionService,

        LeadAdvanceFilterPermission $leadAdvanceFilterPermission,
        UserQueryByType $getUserQueryByType,

    ) {
        $this->leadService = $leadService;
        $this->permissionService = $permissionService;

        $this->leadAdvanceFilterPermission = $leadAdvanceFilterPermission;
        $this->getUserQueryByType = $getUserQueryByType;
    }

    public function index(Request $request)
    {
        try {
            $requestData = $request->validate([
                'entity' => 'nullable|exists:entities,slug',
                'with' => 'nullable|array',
            ]);
            $authUser = auth()->user();

            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $requestData, $entityId);
            // Get the filters from the request
            $filters = $request->input('filters', []);
            // Define the relations and their respective fields to search in
            $relations = [
                'users' => 'uuid',
                'country' => 'id',
                'state' => 'id',
                'city' => 'id',
            ];

            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            // Get the search query and search fields from the request
            $searchQuery = $request->input('searchTerm');
            $searchFields = ['first_name', 'last_name', 'mobile', 'email'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }
            $sortColumn = request()->input('sortBy', 'updated_at') ?? 'updated_at'; // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc') ?? 'desc';
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            if ($sortColumn === 'status') {
                $query->leftJoin('statuses', 'leads.status_id', '=', 'statuses.id')->orderBy('statuses.name', $sortDirection);
            } elseif ($sortColumn === 'user') {
                $query->leftJoin('users as lead_user', 'leads.user_id', '=', 'lead_user.id')->orderBy('lead_user.name', $sortDirection);
            } elseif ($sortColumn === 'updated_by' || $sortColumn === 'updatedBy') {
                $query->leftJoin('users as updater', 'leads.updated_by_id', '=', 'updater.id')->orderBy('updater.name', $sortDirection);
            } elseif ($sortColumn === 'created_by' || $sortColumn === 'createdBy') {
                $query->leftJoin('users as creator', 'leads.created_by_id', '=', 'creator.id')->orderBy('creator.name', $sortDirection);
            } else {
                $query->orderBy("leads.$sortColumn", $sortDirection);
            }

            $leadsPaginated = $query->paginate($perPage, ['*'], 'page', $page);

            $leads = LeadListResource::collection($leadsPaginated);

            return $this->sendPaginationResponse($leads);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function store(StoreLeadRequest $request)
    {
        try {

            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            if ($this->permissionService->canCreate($authUser, $entityId, $requestData)) {
                $data = $this->leadService->create($requestData);
                return $this->sendDataResponse(LeadViewResource::make($data), 'Lead created successfully', status: Response::HTTP_CREATED);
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

    public function show(GetLeadRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();

            // validate entity in slug as well
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $requestData, $entityId);
            $with = $data['with'] ?? [];
            $lead = $query->where('uuid', $uuid)
                ->when($with, function ($query, $with) {
                    return $query->with($with);
                })
                ->firstOrFail();

            // Check listing access
            if (!$lead) {
                return $this->sendPermissionDenied('Lead not found or access denied.');
            }

            if ($this->permissionService->canView($authUser, $entityId, $lead)) {
                return $this->sendDataResponse(LeadViewResource::make($lead));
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

    public function update(UpdateLeadRequest $request, $uuid)
    {
        try {
            $authUser = auth()->user();

            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $request, $entityId);
            $leadToEdit = $query->where('uuid', $uuid)->first();
            if (empty($leadToEdit)) {
                return $this->sendPermissionDenied();
            }

            if ($this->permissionService->canEdit($authUser, $entityId, $leadToEdit)) {
                // $requestData['entity_id'] = $entityId;
                $data = $this->leadService->update($leadToEdit, $requestData);
                return $this->sendDataResponse(LeadViewResource::make($data), 'Lead Updated successfully');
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

    public function destroy($uuid, DeleteLeadRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();

            $entityId = getAuthorizedEntityId($request, $authUser);

            $getRelations = Lead::getForbiddenRelations();
            $leadToDelete = Lead::with($getRelations)->where('uuid', $uuid)->firstOrFail();

            if ($this->permissionService->canDelete($authUser, $entityId)) {
                $forbiddenRelationCounts = $leadToDelete->getForbiddenRelationCounts();
                if (!empty($forbiddenRelationCounts)) {
                    return $this->sendException(message: trans('errors.Relational Data Found'), status: 403);
                }

                $leadToDelete->delete();
                return $this->sendSuccessResponse(message: 'Lead Deleted Successfully');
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

    public function getLeadListings(ValidateLeadEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $data, $entityId);
            $lead = $query->where('uuid', $data['uuid'])->firstOrFail();
            $data = Listing::whereHas('leads', function ($q) use ($lead) {
                $q->where('lead_id', $lead->id);
            })
                ->paginate($perPage, ['*'], 'page', $page);;
            $listingsResource = ListingListResource::collection($data);
            return $this->sendPaginationResponse($listingsResource);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    public function createLeadPreference(StoreLeadPreferenceRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();

            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $request, $entityId);
            $lead = $query->where('uuid', $requestData['uuid'])->first();

            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }

            if ($this->permissionService->canCreatePreferences($authUser, $entityId, $lead)) {
                $response = $this->leadService->storePreference($lead, $requestData);
                return $this->sendDataResponse($response['data'], $response['message'], status: $response['status']);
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

    public function createLeadNote(StoreLeadNoteRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();

            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $request, $entityId);
            $lead = $query->where('uuid', $requestData['uuid'])->first();


            if ($this->permissionService->canCreateOrFetchNote($authUser, $entityId, $lead)) {
                $note = $this->leadService->storeNote($requestData);
                return $this->sendSuccessResponse($note, message: 'Lead Note Created Successfully');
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

    public function getLeadActivityLogs(GetLeadActivityLogRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $entityId = getAuthorizedEntityId($request, $authUser);


            $query = $this->leadService->getLeadsQuery($authUser, $data, $entityId);
            $lead = $query->where('uuid', $data['uuid'])->first();
            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }

            // Check permission to note
            if (!$this->permissionService->canGetActivityLog($authUser, $entityId, $lead)) {
                return $this->sendPermissionDenied();
            }

            $logsQuery = $this->leadService->getActivityLogsQuery($lead->id);

            $logs = $logsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('note', 'ILIKE', "%$term%");
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where(function ($q) use ($term) {
                        $q->where('properties', 'like', "%$term%")->orWhere('description', 'like', "%$term%");
                    });
                })
                ->when($request->created_at, function ($q, $created_at) {
                    $q->whereDate('created_at', "<=", $created_at);
                })
                ->with('causer')
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            return $this->sendPaginationResponse($logs);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getLeadPreferences(ValidateLeadEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();

            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->leadService->getLeadsQuery($authUser, $data, $entityId);
            $lead = $query->where('uuid', $data['uuid'])->first();
            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }
            if ($this->permissionService->canGetPerferenceList($authUser, $entityId, $lead,)) {

                $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
                $sortDirection = request()->input('orderBy', 'desc');

                $preferences = LeadPreference::when($data['with'], function ($query, $with) {
                    // Filter the relations that exist in the developer model
                    $validRelations = collect($with)->filter(function ($relation) {
                        return method_exists(LeadPreference::class, $relation); // Check if the relation exists on the model
                    })->toArray();
                    // Load only valid relations
                    return $query->with($validRelations);
                })->where('lead_id', $lead->id)
                    ->when($request->searchTerm, function ($q, $term) {
                        $q->where('note', 'ILIKE', "%$term%");
                    })
                    ->orderBy($sortColumn, $sortDirection)
                    ->with('createdBy', 'category')
                    ->latest('created_at')
                    ->get();

                return $this->sendDataResponse(LeadPreferenceResource::collection($preferences));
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
    public function deleteLeadPreferences(DeleteLeadPreferenceRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $preference = LeadPreference::where('id', $data['id'])->firstOrFail();
            $lead = Lead::where('id', $preference->lead_id)->firstOrFail();

            if ($this->permissionService->canDeletePreference($authUser, $entityId, $lead)) {
                $preference->delete();
                return $this->sendSuccessResponse('Success', 'Preference deleted successfully');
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

    public function getLeadStatusHistory(ValidateLeadEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $requestData, $entityId);
            $with = $data['with'] ?? [];
            $lead = $query
                ->where('uuid', $requestData['uuid'])
                ->when($with, function ($query, $with) {
                    return $query->with($with);
                })
                ->first();
            if (!$lead) {
                return $this->sendPermissionDenied();
            }

            // Check permission to view status history
            if (!$this->permissionService->canGetStatusHistory($authUser, $entityId, $lead)) {
                return $this->sendPermissionDenied();
            }

            $data = $this->leadService->getStatusHistory($lead->id, $request);
            return $this->sendPaginationResponse($data);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getLeadUserHistory(ValidateLeadEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);


            $query = $this->leadService->getLeadsQuery($authUser, $requestData, $entityId);
            $with = $data['with'] ?? [];
            $lead = $query->where('uuid', $requestData['uuid'])
                ->when($with, function ($query, $with) {
                    return $query->with($with);
                })->first();
            if (!$lead) {
                return $this->sendPermissionDenied();
            }
            // Check permission to view user history
            if (!$this->permissionService->canGetUserHistory($authUser, $entityId, $lead)) {
                return $this->sendPermissionDenied();
            }
            $data = $this->leadService->getUserHistory($lead->id, $request);
            return $this->sendPaginationResponse($data);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getLeadNotes(ValidateLeadEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->leadService->getLeadsQuery($authUser, $data, $entityId);
            $lead = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');

            $notesQuery = $this->leadService->getNotesQuery($authUser, $lead->id, $entityId);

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

            return $this->sendPaginationResponse($notes);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function createLeadEvent(StoreLeadEventRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->leadService->getLeadsQuery($authUser, $requestData, $entityId);
            $lead = $query->where('uuid', $requestData['uuid'])->first();

            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }

            if ($this->permissionService->canCreateEvents($authUser, $entityId, $lead)) {
                $event = $this->leadService->createLeadEvent($requestData);
                return $this->sendDataResponse($event, message: 'Lead Event Created Successfully', status: Response::HTTP_CREATED);
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    public function updateLeadEvent(Request $request)
    {
        $event = Event::find($request->id);
        if (!$event) {
            return $this->sendException(message: 'Event not found', status: 404);
        }
        $event->update($request->all());

        return $this->sendDataResponse($event, message: 'Event updated successfully');
    }

    public function getLeadEvents(GetLeadEventRequest $request)
    {

        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $entityId = getAuthorizedEntityId($request, $authUser);
            $query = $this->leadService->getLeadsQuery($authUser, $requestData, $entityId);
            $lead = $query->where('uuid', $requestData['uuid'])->first();

            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }

            $sortColumn = request()->input('sortBy', 'start_date_time'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            $eventsQuery = $this->leadService->getEventsQuery($authUser, $lead, $entityId);

            $events = $eventsQuery
                ->when($requestData['type_id'] ?? null, function ($query, $type_id) {
                    $query->where('type_id', $type_id);
                })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('title', 'ILIKE', "%$term%");
                })
                ->orderBy($sortColumn, $sortDirection)
                ->with('type', 'users', 'createdBy', 'updatedBy', 'user')
                ->latest('start_date_time')
                ->paginate($perPage, ['*'], 'page', $page);

            return $this->sendPaginationResponse($events);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getLeadsEvents(Request $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->all();

            $entityId = getAuthorizedEntityId($request, $authUser);


            $query = Event::with($request->with ?? ['eventable', 'eventable.status'])->where('eventable_type', 'App\\Models\\Lead')->when($entityId, function ($q) use ($entityId) {
                $q->whereHasMorph(
                    'eventable',
                    [\App\Models\Lead::class],
                    function ($query) use ($entityId) {
                        $query->where('entity_id', $entityId);
                    }
                );
            });
            $filters = $request->input('filters', []);

            $relations = [];

            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            return $this->sendDataResponse($query->get());
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /*
    public function getLeadUsers(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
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
            $query = $this->leadViewPermission->getLeadsQuery($authUser, $entity->id);
            $lead = $query
                ->where('uuid', $data['uuid'])
                ->firstOrFail();
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');

            $users = User::whereHas('leads', function ($q) use ($lead) {
                $q->where('leads.id', $lead->id);
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('name', 'ILIKE', "%$term%");
                })
                ->orderBy($sortColumn, $sortDirection)
                ->with(['createdBy', 'leads' => function ($q) use ($lead) {
                    $q->where('leads.id', $lead->id);
                }])
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
            $usersResource = UserMiniResource::collection($users);
            return $this->sendPaginationResponse($usersResource);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    
    public function getLeadLocations(ValidateLeadEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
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
            $query = $this->leadViewPermission->getLeadsQuery($authUser, $entity->id);
            $lead = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');


            $dataQuery = LeadPreferenceLocation::whereHas('lead', function ($q) use ($lead) {
                $q->where('leads.id', $lead->id);
            });

            $data = $dataQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%")
                    ->orWhere('full_path', 'ILIKE', "%$term%")
                    ->orWhere('alias_full_path', 'ILIKE', "%$term%");
                })
                ->orderBy($sortColumn, $sortDirection)
                ->with(['location'])
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            // Replace the original items with just the location data
            $transformed = $data->getCollection()->map(function ($item) {
                return new LocationMiniResource($item->location);
            });
            $data->setCollection($transformed);

            // Now return
            return $this->sendPaginationResponse($data);

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getLeadDocuments(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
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
            $query = $this->leadViewPermission->getLeadsQuery($authUser, $entity->id);
            $lead = $query
                ->where('uuid', $data['uuid'])
                ->firstOrFail();
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            // return $lead->id;
            $documentsQuery = $this->leadViewPermission->getDocumentsQuery($authUser, $entity->id, $lead->id);
            $documents = $documentsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'ILIKE', "%$term%")->orWhere('description', 'ILIKE',  "%$term%");
                });
            })
                ->orderBy($sortColumn, $sortDirection)
                ->with('createdBy')
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            return $this->sendPaginationResponse($documents);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function deleteLeadDocument(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'document_uuid' => 'required|exists:documents,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $document = Document::where('uuid', $data['document_uuid'])->firstOrFail();

            $lead = Lead::where('uuid', $data['uuid'])->where('entity_id', $entity->id)->firstOrFail();
            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                $leadDocument = LeadDocument::where('document_id', $document->id)
                    ->where('lead_id', $lead->id)
                    ->first();
                $document->delete();
                $leadDocument->delete();
                return $this->sendSuccessResponse();
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    // code done by homesh with handle uuid for filters
    public function homesh_index(Request $request)
    {
        $requestData = $request->validate([
            'entity' => 'nullable|exists:entities,slug',
            'with' => 'nullable|array',
        ]);

        try {
            $request['with'] = collect($request->input('with', []))->merge(['user', 'user.entities'])->toArray();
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

            $query = $this->leadService->getLeadsQuery($authUser, $requestData, $entityId);

            $relations = [
                'users' => 'uuid',
                'country' => 'id',
                'state' => 'id',
                'city' => 'id',
            ];

            $filters = $this->replaceUuidWithIdFromFilters($request->input('filters', []));

            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'legal_name', 'slug', 'description'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $query->orderBy($sortColumn, $sortDirection);

            $paginatedData = $query->paginate($perPage, ['*'], 'page', $page);

            $data = LeadListResource::collection($paginatedData);
            return $this->sendPaginationResponse($data, 'Leads retrieved successfully.', page: $page, perPage: $perPage);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function old_store(StoreLeadRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            // Find existing lead by phone or email
            $superAdmin = $authUser->hasRole('Super Admin');

            $entity = Entity::where('slug',  $requestData['entity'])->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied(title: trans('errors.Unauthorized'), message: trans('errors.Entity not found'));
            }
            $allChildrens = getUserAllChildrenIds($authUser->id, $entity->id);
            $directChildrens = getUserDirectChildrenIds($authUser->id, $entity->id);
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entity->id);
            $request->merge([
                'entity_id' => $entity->id,
                'allChildrens' => $allChildrens,
                'directChildrens' => $directChildrens,
                'departmentUsers' => $departmentUsers
            ]);
            $user = null;
            if (isset($requestData['user_id'])) {
                $user = User::where('id', $requestData['user_id'])->first();
                $requestData['user_id'] = $user->id;
            }

            // Create new lead
            if ($this->leadCreatePermission->canCreateLead($authUser, $requestData, $entity->id)) {
                if ($requestData['entity']) {
                    $requestData['entity_id'] = $entity->id;
                }
                $lead = Lead::create($requestData);
                $lead->languages()->sync($requestData['languages'] ?? []);
                if ($requestData['types'] ?? []) {
                    $lead->types()->sync($requestData['types']);
                }

                return $this->sendDataResponse(LeadViewResource::make($lead), 'Lead created successfully', status: Response::HTTP_CREATED);
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
        public function edit(Request $request, $uuid)
    {
        try {
            $data = $request->validate([
                'with' => 'nullable|array',
                'entity' => 'required|exists:entities,slug'
            ]);
            $with = $data['with'] ?? [];
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');
            $lead = Lead::where('uuid', $uuid)->when($with, function ($q) use ($with) {
                $q->with($with);
            })->firstOrFail();

            $entity = Entity::where('slug',  $data['entity'])->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            $canEdit = $this->leadEditPermission->canEditLead($authUser, $lead, $entity->id);
            // $customFieldsValues = $lead->customFieldsValues()->with('customField')->get();
            // $customFields = CustomField::where('custom_field_model', Lead::class);
            // $hasCustomField = in_array(Lead::class, setting('custom_field_models', []));
            // if ($hasCustomField) {
            // }
            if ($canEdit) {
                $request->merge(['entity_id' => $entity->id]);
                return $this->sendDataResponse(LeadEditResource::make($lead));
            } else {
                return $this->sendException(message: trans('errors.Lead not found'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
            public function addLeadUser(Request $request)
    {
        try {
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'user_uuid' => 'required|exists:users,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole("Super Admin");
            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            $user = User::where('uuid', $data['user_uuid'])->firstOrFail();
            $entity = Entity::where('slug',  $request->entity)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            $userQuery = $this->getUserQueryByType->getUserQuery($authUser, "Edit", "Lead", $entity->id);
            $user = $userQuery->where('uuid', $data['user_uuid'])->first() ?? null;
            if (!$entity || !$user) {
                return $this->sendPermissionDenied();
            }

            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                $lead->users()->attach($user->id, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return $this->sendSuccessResponse();
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function removeLeadUser(Request $request)
    {
        try {
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'user_uuid' => 'required|exists:users,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole("Super Admin");
            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            $user = User::where('uuid', $data['user_uuid'])->firstOrFail();
            $entity = Entity::where('slug',  $request->entity)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            $userQuery = $this->getUserQueryByType->getUserQuery($authUser, "Edit", "Lead", $entity->id);
            $user = $userQuery->where('uuid', $data['user_uuid'])->first() ?? null;
            if (!$entity || !$user) {
                return $this->sendPermissionDenied();
            }

            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                $lead->users()->detach([
                    $user->id
                ]);
                return $this->sendSuccessResponse();
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
        public function uploadMedia(UploadImageRequest $request)
    {
        try {
            $data = $request->validated();

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $filename = $file->getClientOriginalName() . uniqid();
                $path = 'upload/leads';
                $data = $this->saveImageWithVersions($file, $path, $filename);
            }
            if (isset($data['files'])) {
                return $this->sendDataResponse($data['files']);
            } else {
                return $data;
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
           public function fetchModuleSettingsForFilter()
    {
        try {
            $authUser = auth()->user();
            $query = $this->leadAdvanceFilterPermission->getLeadAdvanceFilterQuery($authUser);
            $filters = $query->first();
            if (!$filters) {
                return $this->sendPermissionDenied();
            }
            return $this->sendDataResponse(ModuleSettingResource::make($filters));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function fetchModuleSettingsForForm(Request $request)
    {
        try {
            $authUser = auth()->user();
            $request->validate([
                'type' => 'required|string|in:Create,Update',
                'entity' => 'required|exists:entities,slug',
            ]);
            $moduleSettings = null;
            $entity = Entity::where('slug', $request->entity)->first() ?? null;
            $permissionLevels = [
                'Leads ' . $request->type . ' Level 6',
                'Leads ' . $request->type . ' Level 5',
                'Leads ' . $request->type . ' Level 4',
                'Leads ' . $request->type . ' Level 3',
                'Leads ' . $request->type . ' Level 2',
                'Leads ' . $request->type . ' Level 1',
            ];
            foreach ($permissionLevels as $permissionName) {
                if ($authUser->hasPermissionTo($permissionName, $entity->id)) {
                    $permission = Permission::where('name', $permissionName)->first();

                    if ($permission) {
                        $moduleSettings = ModuleSetting::where('model', 'App\Models\Lead')
                            ->where('permission_id', $permission->id)
                            ->first();
                    }
                }
            }
            return $this->sendDataResponse(ModuleSettingResource::make($moduleSettings));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function updateColumn(UpdateColumn $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $lead = Lead::where('uuid', $uuid)->firstOrFail();
            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {

                $lead->update([$data['column'] => $data['value']]);
                return $this->sendSuccessResponse(message: trans('messages.Lead Updated Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function syncLeadTags(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'tags' => 'required|array',
                'tags.*' => 'string',
                'entity' => 'required|exists:entities,slug',
            ]);

            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                $tagNames = $data['tags'];
                $tags = [];
                foreach ($tagNames as $tagName) {
                    $tag = Tag::firstOrCreate(['name' => strtoupper($tagName), 'entity_id' => $entity->id, 'user_id' => $authUser->id]);
                    $tags[] = $tag->id;
                }
                $lead->tags()->syncWithoutDetaching($tags);
                return $this->sendSuccessResponse(message: trans('messages.Lead Tags Synced Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function removeLeadTag(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'id' => 'required|exists:tags,id',
                'entity' => 'required|exists:entities,slug',
            ]);

            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                $tag = Tag::find($data['id']);
                $lead->tags()->detach($tag);
                return $this->sendSuccessResponse(message: trans('messages.Lead Tags Removed Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function createLeadEvent(StoreLeadEventRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();

            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                if (isset($data['status_id'])) {
                    $lead->update([
                        'status_id' => $data['status_id']
                    ]);
                }
                $data['eventable_id'] = $lead->id;
                $data['eventable_type'] = Lead::class;

                if ($data['type']) {
                    $type = Type::where('name', $data['type'])->first();
                    $data['type_id'] = $type->id;
                }


                $event = Event::create($data);

                if ($data['users'] ?? false) {
                    $users = User::whereIn('uuid', $data['users'])->pluck('id');
                    $event->users()->sync($users);
                }

                return $this->sendDataResponse($event, message: trans('messages.Lead Event Created Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
        public function createLeadLocations(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'entity' => 'required|exists:entities,slug',
                'locations' => 'nullable|array'
            ]);

            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                if ($data['locations']) {
                    $lead->locations()->sync($data['locations']);
                }
                return $this->sendDataResponse($lead->locations, message: trans('messages.Lead Preference Created Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
        public function createLeadDocuments(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'documents' => 'required|array',
                'entity' => 'required|exists:entities,slug',
            ]);

            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)
                ->where('active', true)
                ->when(!$superAdmin, function ($q) {
                    $q->whereHas('users', function ($q) {
                        $q->where('users.id', auth()->id());
                    });
                })
                ->first();

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                $documents = [];

                foreach ($data['documents'] as $docData) {
                    $document = new Document([
                        'uuid' => Str::uuid()->toString(),
                        'name' => $docData['name'] ?? null,
                        'file_name' => $docData['file_name'] ?? null,
                        'document_number' => $docData['document_number'] ?? null,
                        'password' => $docData['password'] ?? null,
                        'description' => $docData['description'] ?? null,
                        'expiry_date' => $docData['expiry_date'] ? Carbon::parse($docData['expiry_date']) : null,
                        'thumbnail_path' => $docData['thumbnail_path'] ?? null,
                        'full_path' => $docData['full_path'] ?? null,
                        'original_path' => $docData['original_path'] ?? null,
                        'extension' => $docData['extension'] ?? null,
                        'size' => $docData['size'] ?? null,
                        'meta' => $docData['meta'] ?? null,
                        'active' => $docData['active'] ?? true,
                        'type_id' => $docData['type_id'] ?? null,
                        'category_id' => $docData['category_id'] ?? null,
                        'created_by_id' => $authUser->id,
                        'updated_by_id' => $authUser->id,
                    ]);

                    $document->save();
                    $lead->documents()->attach($document->id, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $documents[] = $document->id;
                }
                $docs = Document::whereIn('id', $documents)->first();
                return $this->sendDataResponse($docs, title: trans('messages.Lead Document Created Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
        public function getLeadTags(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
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
            $query = $this->leadViewPermission->getLeadsQuery($authUser, $entity->id);
            $lead = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($lead)) {
                return $this->sendPermissionDenied();
            }

            $tagsQuery = $this->leadViewPermission->getTagsQuery($authUser, $entity->id, $lead);

            $tags = $tagsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->with('user')
                ->latest('tags.created_at')
                ->select('tags.id', 'tags.name')
                ->get();

            return $this->sendDataResponse($tags);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
        public function updateLeadDocument(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:leads,uuid',
                'document_uuid' => 'required|exists:documents,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $lead = Lead::where('uuid', $data['uuid'])->firstOrFail();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)
                ->where('active', true)
                ->when(!$superAdmin, function ($q) {
                    $q->whereHas('users', function ($q) {
                        $q->where('users.id', auth()->id());
                    });
                })
                ->first();

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            if ($this->leadEditPermission->canEditLead($authUser, $lead, $entity->id)) {
                $document = Document::where('uuid', $data['document_uuid'])->firstOrFail();

                $data = [
                    'name' => $request->name ?? null,
                    'file_name' => $request->file_name ?? null,
                    'document_number' => $request->document_number ?? null,
                    'password' => $request->password ?? null,
                    'description' => $request->description ?? null,
                    'expiry_date' => $request->expiry_date ?? null,
                    'thumbnail_path' => $request->thumbnail_path ?? null,
                    'full_path' => $request->full_path ?? null,
                    'original_path' => $request->original_path ?? null,
                    'extension' => $request->extension ?? null,
                    'size' => $request->size ?? null,
                    'meta' => $request->meta ?? null,
                    'active' => $request->active ?? true,
                    'type_id' => $request->type_id ?? null,
                    'category_id' => $request->category_id ?? null,
                    'updated_by_id' => $authUser->id,
                ];

                $document->update($data);

                return $this->sendSuccessResponse($document, trans('messages.Lead Document Updated Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    */
}
