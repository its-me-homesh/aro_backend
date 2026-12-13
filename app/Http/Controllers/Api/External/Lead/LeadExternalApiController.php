<?php

namespace App\Http\Controllers\Api\External\Lead;

use App\Http\Controllers\Controller;
// Requests
use App\Http\Resources\External\Lead\LeadListExternalResource;
use App\Http\Resources\External\Lead\LeadViewExternalResource;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Lead\GetLeadRequest;
use App\Http\Requests\Lead\StoreLeadEventRequest;
use App\Http\Requests\Lead\StoreLeadRequest;
use App\Http\Requests\Lead\UpdateLeadRequest;
use App\Http\Requests\Upload\UploadImageRequest;
use App\Http\Requests\Lead\StoreLeadNoteRequest;
use App\Http\Requests\Lead\ValidateLeadEntityRequest;
use App\Http\Requests\Lead\DeleteLeadRequest;
use App\Http\Requests\Lead\Preference\StoreLeadPreferenceRequest;
use App\Http\Requests\Lead\Preference\DeleteLeadPreferenceRequest;
use App\Http\Requests\Lead\GetLeadActivityLogRequest;

use App\Http\Requests\User\UpdateColumn;

// Includes
use App\Http\Resources\Lead\LeadEditResource;
use App\Http\Resources\Lead\LeadListResource;
use App\Http\Resources\Lead\LeadViewResource;
use App\Http\Resources\Listing\ListingListResource;

// Services
use App\Http\Resources\ModuleSetting\ModuleSettingResource;
use App\Http\Resources\User\UserMiniResource;
use App\Models\CustomField;
use App\Models\Document;
use App\Models\Entity;
use App\Models\LeadPreferenceLocation;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\LeadNote;
use App\Models\LeadPreference;
use App\Models\LeadStatusHistory;
use App\Models\LeadUserHistory;
use App\Models\Listing;
use App\Models\Location;
use App\Models\ModuleSetting;
use App\Models\Note;
use App\Models\Tag;
use App\Models\Type;
use App\Models\User;
use App\Services\Common\UserQueryByType;
use App\Services\Lead\LeadAdvanceFilterPermission;
use App\Services\Lead\LeadListPermission;
use App\Services\Lead\LeadService;
use App\Services\Lead\LeadUpdateService;
use App\Services\Lead\LeadViewPermission;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Permission;

use App\Http\Resources\Lead\LeadPreferenceResource;
use App\Http\Resources\Location\LocationMiniResource;
use App\Models\LeadLocation;

class LeadExternalApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;
    protected $leadService;
    protected $leadEditPermission;

    protected $leadViewPermission;
    protected $leadListPermission;
    protected $leadAdvanceFilterPermission;
    protected $getUserQueryByType;

    public function __construct(
        LeadService $leadService,
        LeadViewPermission $leadViewPermission,
        LeadListPermission $leadListPermission,
        LeadAdvanceFilterPermission $leadAdvanceFilterPermission,
        UserQueryByType $getUserQueryByType,
    ) {
        $this->leadService = $leadService;
        $this->leadViewPermission = $leadViewPermission;
        $this->leadListPermission = $leadListPermission;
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
            $leadsPaginated = $query->orderBy($sortColumn, $sortDirection)->paginate($perPage, ['*'], 'page', $page);

            $leads = LeadListExternalResource::collection($leadsPaginated);

            return $this->sendPaginationResponse($leads);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function store(StoreLeadRequest $request)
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

            // Create new lead
                $data = $this->leadService->create($requestData);
            $data->load('languages','listing','status','source','preferences','entity','medium','locations','country','nationality','city','state','user','createdBy','offeringType');
                return $this->sendDataResponse(LeadViewExternalResource::make($data), 'Lead created successfully', status: Response::HTTP_CREATED);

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
            $data = $query
                ->where('uuid', $uuid)
                ->when($with, function ($query, $with) {
                    return $query->with($with);
                })
                ->firstOrFail();

            if ($data) {
                $request->merge(['entity_id' => $entityId]);
                return $this->sendDataResponse(LeadViewExternalResource::make($data));
            } else {
                return $this->sendException(message: trans('errors.Lead not found'), status: 404);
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
            $lead = Lead::where('uuid', $uuid)->firstOrFail();
            $requestData = $request->validated();
            $superAdmin = $authUser->hasRole('Super Admin');

            $entityId = getAuthorizedEntityId($request, $authUser);

            if (isset($requestData['user_id'])) {
                $user = User::where('id', $requestData['user_id'])->first();
                $requestData['user_id'] = $user->id;
                $request->merge([
                    'user_id' => $user->id,
                ]);
            }

                // $requestData['entity_id'] = $entityId;

                $data = $this->leadService->update($lead, $requestData);
            $data->load('languages','listing','status','source','preferences','entity','medium','locations','country','nationality','city','state','user','createdBy','offeringType');
                return $this->sendDataResponse(LeadViewExternalResource::make($data), 'Lead Updated successfully');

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


                $forbiddenRelationCounts = $leadToDelete->getForbiddenRelationCounts();
                if (!empty($forbiddenRelationCounts)) {
                    return $this->sendException(message: trans('errors.Relational Data Found'), status: 403);
                }

                $leadToDelete->delete();
                return $this->sendSuccessResponse(message: trans('messages.Lead Deleted Successfully'));
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }





}
