<?php

namespace App\Http\Controllers\Api\Country;

use App\Http\Controllers\Controller;
use App\Http\Resources\Country\CountryResource;
use App\Http\Requests\Country\StoreCountryRequest;
use App\Http\Requests\Country\UpdateCountryRequest;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\Country;
use Illuminate\Support\Facades\Log;

class CountryApiController extends Controller
{
    use FiltersTrait, FilesTrait;

    public function index(Request $request)
    {
        try {
            $query = Country::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Country::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            
            $relations = [];
           
            $filters = $request->input('filters', []);
            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];
        
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            $query->orderBy($sortColumn, $sortDirection);
            $query->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Country::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            $data = CountryResource::collection($dataPaginated);
            return $this->sendPaginationResponse($data, 'Countries retrieved successfully.', page: $page, perPage: $perPage);
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving countries.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }

    public function store(StoreCountryRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = Country::create($requestData);

            return $this->sendDataResponse(CountryResource::make($data), message:'Country Created Successfully', status: Response::HTTP_CREATED);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating Country.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }       
    }
    public function show(Request $request, $uuid)
    {
        try{
            
            $data = Country::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(CountryResource::make($data), message:'Country fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Country.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function update(UpdateCountryRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $data = Country::where('uuid', $uuid)->firstOrFail();
            $data->update($requestData);
            return $this->sendDataResponse(CountryResource::make($data), 'Country updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Country.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function destroy(string $uuid)
    {
        try {
            $data = Country::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','Country deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting Country.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
