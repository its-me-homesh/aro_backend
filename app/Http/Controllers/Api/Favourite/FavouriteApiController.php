<?php

namespace App\Http\Controllers\Api\Favourite;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Requests\Favourite\StoreFavouriteRequest;
use App\Http\Requests\Favourite\UpdateFavouriteRequest;
use App\Http\Resources\Favourite\FavouriteResource;
use App\Traits\FiltersTrait;
use App\Models\Favourite;

class FavouriteApiController extends Controller
{
    use FiltersTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $favouriteQuery = Favourite::query();
            $favouriteQuery = $favouriteQuery->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Favourite::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            $filters = $request->input('filters', []);
            $relations = [];

            foreach ($filters as $filter) {
                $favouriteQuery = $this->getFilteredQuery($favouriteQuery, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

            // Apply the search query to the query
            if ($searchQuery) {
                $favouriteQuery = $this->getFilteredQuery($favouriteQuery, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $favouriteQuery->orderBy($sortColumn, $sortDirection);
            $favouriteQuery->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Favourite::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });

            $paginatedData = $favouriteQuery->paginate($perPage, ['*'], 'page', $page);;
            $data = FavouriteResource::collection($paginatedData);
            return $this->sendPaginationResponse($data, 'Favourites retrieved successfully.', page: $page, perPage: $perPage);
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving countries.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreFavouriteRequest $request)
    {
        try {
            $requestData = $request->validated();
            $data = Favourite::create($requestData);

            return $this->sendDataResponse(FavouriteResource::make($data), message: 'Bed Created Successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating Favourite.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id)
    {
        try {
            $data = Favourite::where('id', $id)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(FavouriteResource::make($data), message: 'Favourite fetched successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Favourite.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFavouriteRequest $request, $id)
    {
        try {
            $requestData = $request->validated();
            $data = Favourite::where('id', $id)->firstOrFail();
            $data->update($requestData);
            return $this->sendDataResponse(FavouriteResource::make($data), 'Favourite updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Favourite.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $data = Favourite::where('id', $id)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success', 'Favourite deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
