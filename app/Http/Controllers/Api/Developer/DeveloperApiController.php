<?php

namespace App\Http\Controllers\Api\Developer;

use App\Http\Controllers\Controller;

// Requests
use App\Http\Requests\Developer\StoreDeveloperRequest;
use App\Http\Requests\Developer\UpdateDeveloperRequest;
use App\Http\Requests\Developer\GetDeveloperActivityLogRequest;

// Resources
use App\Http\Resources\Developer\DeveloperResource;

// Models
use App\Models\Developer;
use App\Models\Project;

// Includes
use App\Models\Note;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Activitylog\Models\Activity;
use App\Traits\LogsRelationships;
use App\Services\Developer\DeveloperService;

class DeveloperApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;
    use LogsRelationships;

    protected $developerService;

    public function __construct(DeveloperService $developerService) 
    {
        $this->developerService = $developerService;
    }

    public function index(Request $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers List')) {
                return $this->sendPermissionDenied();
            }
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');

            $query = $this->developerService->getDevelopersQuery($authUser, $request);
            $relations = [];

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'slug', 'description'];
            $filters = $request->input('filters', []);

            // Apply the filters to the query
            foreach ($filters as $filter) {

                $query = $this->getFilteredQuery($query, $filter, $relations);
                
            }
            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }

            if($sortColumn == 'updated_by' || $sortColumn == 'updatedBy') {
                $query->LeftJoin('users', 'developers.updated_by_id', '=', 'users.id')->orderBy('users.name', $sortDirection);
            } elseif($sortColumn == 'created_by' || $sortColumn == 'createdBy') {
                $query->LeftJoin('users', 'developers.created_by_id', '=', 'users.id')->orderBy('users.name', $sortDirection);
            } else{
                $query->orderBy($sortColumn, $sortDirection);
            }

            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            $data = DeveloperResource::collection($dataPaginated);

            return $this->sendPaginationResponse($data, 'Developers retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function store(StoreDeveloperRequest $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers Create')) {
                return $this->sendPermissionDenied();
            }
            $requestData = $request->validated();

            $developer = Developer::create($requestData);

            return $this->sendDataResponse(DeveloperResource::make($developer), 'Developer created successfully', status: Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function show($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers View')) {
                return $this->sendPermissionDenied();
            }
            $developer = Developer::where('uuid', $uuid)->firstOrFail();
            $developer->load(['state', 'country']);
            $data = new DeveloperResource($developer);
            return $this->sendDataResponse($data, 'Developer fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function update(UpdateDeveloperRequest $request, $uuid)
    {

        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers Edit')) {
                return $this->sendPermissionDenied();
            }
           
            $requestData = $request->validated();
            $model = Developer::where('uuid', $uuid)->firstOrFail();
            $data = $this->developerService->update($model, $requestData);
            return $this->sendDataResponse(DeveloperResource::make($data), 'Developer updated successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function destroy($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers Delete')) {
                return $this->sendPermissionDenied();
            }
            $developer = Developer::where('uuid', $uuid)->firstOrFail();
            $developer->delete();
            return $this->sendSuccessResponse('Success','Developer deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getDeveloperActivityLogs(GetDeveloperActivityLogRequest $request)
    {
        try {
            $authUser = auth()->user();
           
            $requestData = $request->validated();
            $developer = Developer::where('uuid', $request->uuid)->first() ?? [];

            if (empty($developer) || $authUser->cannot('Developers Activity Logs')) {
                return $this->sendPermissionDenied();
            }
            $logs = $this->developerService->getActivityLogsQuery($developer->id)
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

    public function createDeveloperNote(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:developers,uuid',
                'note' => 'required|string',
                'attachment' => 'nullable|string',
            ]);

            $developer = Developer::where('uuid', $data['uuid'])->firstOrFail();

            $note = Note::create($data);
            $developer->notes()->attach($note->id, [
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return $this->sendSuccessResponse($note, message: trans('messages.Developer Note Created Successfully'));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getDeveloperNotes(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:developers,uuid',
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $developer = Developer::where('uuid', $data['uuid'])
                ->first();
            if (empty($developer)) {
                return $this->sendPermissionDenied();
            }
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');

            $notes = Note::whereHas('developers', fn ($q) => $q->where('developers.id', $developer->id))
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

}
