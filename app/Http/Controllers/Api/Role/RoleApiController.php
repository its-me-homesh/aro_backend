<?php

namespace App\Http\Controllers\Api\Role;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Intervention\Image\Colors\Rgb\Channels\Red;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use Spatie\Permission\Models\Role;
use App\Http\Resources\Role\RoleResource;

class RoleApiController extends Controller
{
    use FiltersTrait, FilesTrait;

    public function index(Request $request)
    {
        try {
            $roleQuery = Role::query();
            $roleQuery = $roleQuery->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Role::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            
            $relations = [];

            $filters = $request->input('filters', []);
           
            foreach ($filters as $filter) {
                $roleQuery = $this->getFilteredQuery($roleQuery, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

            // Apply the search query to the query
            if ($searchQuery) {
                $roleQuery = $this->getFilteredQuery($roleQuery, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $roleQuery->orderBy($sortColumn, $sortDirection);
            $roleQuery->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Role::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $rolePaginated = $roleQuery->paginate($perPage, ['*'], 'page', $page);
            $finalTotal = $rolePaginated->total();
            $paginatedData = $rolePaginated->getCollection();

            $roles = RoleResource::collection($paginatedData);
            
            return $this->sendPaginationResponse($roles, 'Roles retrieved successfully.', page: $page, perPage: $perPage, totalRecords: $finalTotal);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving Roles.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }
}
