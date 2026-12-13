<?php

namespace App\Http\Controllers\Api\Download;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Requests\Download\StoreDownloadRequest;
use App\Http\Requests\Download\UpdateDownloadRequest;
use App\Http\Resources\Download\DownloadResource;
use App\Traits\FiltersTrait;
use App\Models\Download;

class DownloadApiController extends Controller
{
    use FiltersTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $downloadQuery = Download::query();
            $downloadQuery = $downloadQuery->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Download::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            $filters = $request->input('filters', []);
            $relations = [];

            foreach ($filters as $filter) {
                $downloadQuery = $this->getFilteredQuery($downloadQuery, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

            // Apply the search query to the query
            if ($searchQuery) {
                $downloadQuery = $this->getFilteredQuery($downloadQuery, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $downloadQuery->orderBy($sortColumn, $sortDirection);
            $downloadQuery->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Download::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });

            $paginatedData = $downloadQuery->paginate($perPage, ['*'], 'page', $page);;
            $data = DownloadResource::collection($paginatedData);
            return $this->sendPaginationResponse($data, 'Downloads retrieved successfully.', page: $page, perPage: $perPage);
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving countries.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDownloadRequest $request)
    {
        try {
            $requestData = $request->validated();
            $data = Download::create($requestData);

            return $this->sendDataResponse(DownloadResource::make($data), message: 'Bed Created Successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating Download.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id)
    {
        try {
            $data = Download::where('id', $id)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(DownloadResource::make($data), message: 'Download fetched successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Download.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDownloadRequest $request, $id)
    {
        try {
            $requestData = $request->validated();
            $data = Download::where('id', $id)->firstOrFail();
            $data->update($requestData);
            return $this->sendDataResponse(DownloadResource::make($data), 'Download updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Download.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $data = Download::where('id', $id)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success', 'Download deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
