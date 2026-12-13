<?php

namespace App\Http\Controllers\Api\Event;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

// Traits
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Traits\LogsRelationships;

// Request
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;


// Resource
use App\Http\Resources\Event\EventResource;

// Model
use App\Models\Event;

class EventApiController extends Controller
{

    use FiltersTrait;
    use FilesTrait;
    use LogsRelationships;

    public function index(Request $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Events View')) {
                return $this->sendPermissionDenied();
            }
            $eventsQuery = Event::query();

            $relations = [];

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'slug', 'description'];

            // Apply the search query to the query
            if ($searchQuery) {
                $eventsQuery = $this->getFilteredQuery($eventsQuery, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $eventsPaginated = $eventsQuery->paginate($perPage, ['*'], 'page', $page);
            $events = EventResource::collection($eventsPaginated);

            return $this->sendPaginationResponse($events, page: $page, perPage: $perPage);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function store(StoreEventRequest $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Events Create')) {
                return $this->sendPermissionDenied();
            }
            $data = $request->validated();
            $event = Event::create($data);
            return $this->sendDataResponse(EventResource::make($event), 'Event created successfully', status: Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function show($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Events View')) {
                return $this->sendPermissionDenied();
            }
            $event = Event::where('uuid', $uuid)->firstOrFail();
            $data = new EventResource($event);
            return $this->sendDataResponse($data, 'Event fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function update(UpdateEventRequest $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Events Update')) {
                return $this->sendPermissionDenied();
            }
            $data = $request->validated();
            $event = Event::where('uuid', $uuid)->firstOrFail();
            $event->update($data);
            return $this->sendDataResponse(EventResource::make($event), 'Event updated successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function destroy($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Events Delete')) {
                return $this->sendPermissionDenied();
            }
            $event = Event::where('uuid', $uuid)->firstOrFail();
            $event->delete();
            return $this->sendSuccessResponse('Event deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
