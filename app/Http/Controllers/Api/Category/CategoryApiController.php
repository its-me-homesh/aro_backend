<?php

namespace App\Http\Controllers\Api\Category;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Resources\Category\CategoryResource;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Services\Category\CategoryService;

use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\Category;

class CategoryApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $categoryService;

    public function __construct(
        CategoryService $categoryService
    ) {
        $this->categoryService = $categoryService;
    }

    public function index(Request $request)
    {
        try {
            $query = Category::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Category::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            
            $relations = [];
            $filters = $request->input('filters', []);
           
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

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
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Category::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $paginatedData = $query->paginate($perPage, ['*'], 'page', $page);
            $data = CategoryResource::collection($paginatedData);

            return $this->sendPaginationResponse($data, 'Category retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving Category.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->categoryService->createData($requestData);
            return $this->sendDataResponse(CategoryResource::make($data), message:'Category Created Successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating Category.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        } 
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $uuid)
    {
        try{
            $data = Category::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(CategoryResource::make($data), message:'Category fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Category.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $model = Category::where('uuid', $uuid)->firstOrFail();
            $data = $this->categoryService->updateData($model, $requestData);
            return $this->sendDataResponse(CategoryResource::make($data), 'Category updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Category.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($uuid)
    {
        try {
            $data = Category::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','Category deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting Category.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
