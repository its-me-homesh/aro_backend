<?php

namespace App\Http\Controllers\Api\Ajax;

use anlutro\LaravelSettings\Facades\Setting;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
use App\Http\Resources\Amenity\AmenityMiniResource;
use App\Http\Resources\Category\CategoryMiniResource;
use App\Http\Resources\Developer\DeveloperMiniResource;
use App\Http\Resources\Location\LocationMiniResource;
use App\Http\Resources\Project\ProjectMiniResource;
use App\Http\Resources\Listing\ListingDropdownResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Type\TypeMiniResource;
use App\Http\Resources\Portal\PortalMiniResource;
use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\State\StateMiniResource;
use App\Http\Resources\City\CityMiniResource;
use App\Http\Resources\Entity\EntityMiniResource;
use App\Http\Resources\Language\LanguageMiniResource;
use App\Http\Resources\OfferingType\OfferingTypeMiniResource;
use App\Http\Resources\View\ViewMiniResource;
use App\Http\Resources\Role\RoleResource;
use App\Http\Resources\Status\StatusMiniResource;
use App\Http\Resources\Source\SourceMiniResource;
use App\Http\Resources\Medium\MediumMiniResource;
use App\Http\Resources\Model\ModelMiniResource;
use App\Http\Resources\Lead\LeadMiniResource;
use App\Models\Amenity;
use App\Models\Bath;
use App\Models\Bed;
use App\Models\Category;
use App\Models\City;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Listing;
use App\Models\Department;
use App\Models\Developer;
use App\Models\Entity;
use App\Models\Language;
use App\Models\Lead;
use App\Models\Location;
use App\Models\MailboxProvider;
use App\Models\Medium;
use App\Models\Module;
use App\Models\OfferingType;
use App\Models\Portal;
use App\Models\Project;
use App\Models\Source;
use App\Models\State;
use App\Models\Status;
use App\Models\Type;
use App\Models\User;
use App\Models\View;
use App\Models\Zone;
use App\Services\Common\UserQueryByType;
use App\Services\User\UserListPermission;
use App\Services\User\UserViewPermission;
use App\Traits\DealTrait;
use App\Traits\FilesTrait;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;

class AjaxApiController extends Controller
{
    use FilesTrait;
    protected $userViewPermission;
    protected $getUserQueryByType;
    protected $userListPermission;

    public function __construct() {}
    //create a function to get all the roles
    public function getRoles(Request $request)
    {
        try {
            if (Gate::denies("Roles View")) {
                return $this->sendPermissionDenied();
            }
            $superAdmin = auth()->user()->hasRole('Super Admin');

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Role::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->when(!$superAdmin, fn($q) => $q->where('name', '<>', 'Super Admin'))
                ->select('id', 'uuid', 'name');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalProjects = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'name'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalProjects);
                }
                $dataResource = RoleResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Roles retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = RoleResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Roles retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function fetchPfLocationData(Request $request)
    {
        $validatedData = $request->validate([
            "search"             => "required",
            'sub_community'      => "nullable",
            'community_property' => "nullable"
        ]);

        $res = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36'
        ])->get('https://www.propertyfinder.ae/api/pwa/locations', [
            'locale' => 'en',
            'filters.name' => $request->search,
            'pagination.limit' => 10,
        ]);
        $data = $res->json();
        $locations = $data['data']['attributes'] ?? [];
        $locationsData = array();
        foreach ($locations as $key => $location) {
            $locationsArray = explode(', ', $location['path_name']);
            $locationsData[$key]['id'] = $location['id'];
            $locationsData[$key]['tower'] = $location['location_type'] == "TOWER" ? $location['name'] : null;
            $locationsData[$key]['community'] = $location['location_type'] == "COMMUNITY" ? $location['name'] : $locationsArray[1] ?? null;

            if (!isset($locationsArray[2]) &&  $location['location_type'] == "TOWER") {
                $locationsData[$key]['sub_community'] = $location['name'] ?? null;
                $locationsData[$key]['tower'] = null;
            } elseif ($location['location_type'] == "SUBCOMMUNITY") {
                $locationsData[$key]['sub_community'] = $location['name'] ?? null;
            }

            $locationsData[$key]['response_path_name'] = $location['path_name'] ?? null;

            $locationsData[$key]['city'] = ucfirst($location['url_city_slug']) ?? null;
            $locationsData[$key]['name'] = $location['name'];
            $locationsData[$key]['response'] = $location;
        }
        return $locationsData;
    }

    public function searchPropertyFinderLocation(Request $request)
    {
        $validatedData = $request->validate([
            "search"             => "required"
        ]);
        $res = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36'
        ])->get('https://www.propertyfinder.ae/api/pwa/locations', [
            'locale' => 'en',
            'filters.name' => $request->search,
            'pagination.limit' => 10,
        ]);
        $data = $res->json();
        $locations = $data['data']['attributes'] ?? [];
        $locationsData = array();
        foreach ($locations as $key => $location) {
            $locationsArray = explode(', ', $location['path_name']);
            $locationsData[$key]['id'] = $location['id'];
            $locationsData[$key]['tower'] = $location['location_type'] == "TOWER" ? $location['name'] : null;
            $locationsData[$key]['community'] = $location['location_type'] == "COMMUNITY" ? $location['name'] : $locationsArray[1] ?? null;

            if (!isset($locationsArray[2]) &&  $location['location_type'] == "TOWER") {
                $locationsData[$key]['sub_community'] = $location['name'] ?? null;
                $locationsData[$key]['tower'] = null;
            } elseif ($location['location_type'] == "SUBCOMMUNITY") {
                $locationsData[$key]['sub_community'] = $location['name'] ?? null;
            }

            $locationsData[$key]['response_path_name'] = $location['path_name'] ?? null;

            $locationsData[$key]['city'] = ucfirst($location['url_city_slug']) ?? null;
            $locationsData[$key]['name'] = $location['name'];
            $locationsData[$key]['response'] = $location;
        }
        return $locationsData;
    }

    public function getDepartments(Request $request)
    {
        try {
            if (Gate::denies("Departments View")) {
                return $this->sendPermissionDenied();
            }

            $departments = Department::when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->select('id', 'uuid', 'name')
                ->get();
            return response()->json($departments);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getPortals(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Portal::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->where('active', 1)->select('id', 'uuid', 'name', 'thumbnail_image_path', 'display_order', 'active');
            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'name', 'thumbnail_image_path', 'display_order', 'active'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = PortalMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Portals retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = PortalMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Portals retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getCountries(Request $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Locations View')) {
                return $this->sendPermissionDenied();
            }
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);


            $query = Country::query();
            $additionalQuery = $query->clone();


            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            });

            if ($isPaginated) {
                $paginator = $query->paginate($perPage, ['*'], 'page', $page);

                $items = collect($paginator->items());

                if ($request->additionalData) {
                    $additionalData = $additionalQuery
                        ->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->get();

                    $items = $items->merge($additionalData);
                }

                $locationResource = CountryMiniResource::collection($items);
                return $this->sendDataResponse($locationResource, message: 'Countries retrieved successfully');
            } else {
                $data = $query->get();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])->get();
                    $data = $data->merge($additionalData);
                }
                $locationResource = CountryMiniResource::collection($data);
                return $this->sendDataResponse($locationResource, message: 'Countries retrieved successfully');
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
        /*
        try {

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Country::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->orderBy('id', 'asc')
                ->select(['id', 'uuid', 'name', 'currency',]);

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'name', 'currency'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = CountryMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Countries retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = CountryMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Countries retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
            */
    }
    public function getBeds(Request $request)
    {
        try {

            $data = Bed::when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->where('active', true)
                ->orderBy('display_order', 'asc')
                ->select(['uuid', 'id', 'name', 'display_order', 'active'])
                ->get();

            return $this->sendDataResponse($data, message: 'Beds retrieved successfully');
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getListings(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Listing::query();
            $additionalQuery = $query->clone();

            $searchFields = ['title', 'ref_number', 'price', 'uuid', 'unit_number'];
            $searchQuery = $request->input('searchTerm');

            if ($query && !empty($searchFields)) {
                $query->where(function ($query) use ($searchQuery, $searchFields) {
                    foreach ($searchFields as $field) {
                        $query->orWhere($field, 'ILIKE', "%{$searchQuery}%");
                    }
                });
            }

            $query = $query->when($request->entity_id, function ($q, $entityId) {
                $q->where('entity_id', $entityId);
            })->when($request->entity, function ($q, $entity) {
                $q->whereHas('entity', function ($q) use ($entity) {
                    $q->where('slug', $entity);
                });
            })
                ->orderBy('updated_at', 'asc')
                ->select(['id', 'uuid', 'entity_id', 'ref_number', 'title', 'unit_number']);

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'entity_id', 'ref_number', 'title', 'unit_number'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = ListingDropdownResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Listings retrieved successfully');
            } else {

                $data = $query->get();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'entity_id', 'ref_number', 'title', 'unit_number'])
                        ->get();
                    $data = $data->merge($additionalData);
                }
                $dataResource = ListingDropdownResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Listings retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getProjects(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Project::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->when($request->developer_id, function ($q, $developer) {
                $q->where('developer_id', $developer);
            })
                ->when($request->with, function ($query, $with) {
                    $validRelations = collect($with)->filter(function ($relation) {
                        return method_exists(Project::class, $relation); // Check if the relation exists on the model
                    })->toArray();
                    return $query->with($validRelations);
                })
                ->orderBy('display_order', 'asc');
            //->select(['id', 'uuid', 'name', 'display_order', 'active', 'developer_id']);

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->when($request->with, function ($query, $with) {
                            $validRelations = collect($with)->filter(function ($relation) {
                                return method_exists(Project::class, $relation); // Check if the relation exists on the model
                            })->toArray();
                            return $query->with($validRelations);
                        })
                        //->select(['id', 'uuid', 'name', 'display_order', 'active', 'developer_id'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = ProjectMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Project retrieved successfully');
            } else {

                $data = $query->get();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->with('developer:id,uuid,name')
                        ->select(['id', 'uuid', 'name', 'display_order', 'active', 'developer_id'])
                        ->get();
                    $data = $data->merge($additionalData);
                }
                $dataResource = ProjectMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Project retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getLanguages(Request $request)
    {
        try {

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Language::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->orderBy('name', 'asc')
                ->select(['id', 'uuid', 'name']);

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'name'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = LanguageMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Language retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = LanguageMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Language retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getBaths(Request $request)
    {
        try {
            $data = Bath::when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->where('active', true)
                ->orderBy('display_order', 'asc')
                ->select(['uuid', 'name', 'display_order', 'active'])
                ->orderBy('display_order', 'asc')
                ->get();
            return $this->sendDataResponse($data, message: 'Beds retrieved successfully');
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getStatesByCountry(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = State::query();
            $additionalQuery = $query->clone();

            $data = $query->when($request->has('country_id'), function ($q) use ($request) {
                $q->whereHas('country', function ($q) use ($request) {
                    $q->where('id', $request->country_id);
                });
            }, function ($q) {
                $q->whereNull('country_id');
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('name', 'ILIKE', "%$term%");
                })
                ->select(['id', 'uuid', 'name'])
                ->get();
            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'name'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = StateMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'State retrieved successfully');
            } else {

                $data = $query->get();
                $projectResource = StateMiniResource::collection($data);

                return $this->sendDataResponse($projectResource, message: 'State retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getStates(Request $request)
    {
        try {
            $data = State::when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('name', 'ILIKE', "%$term%");
                })
                ->select(['id', 'name'])
                ->limit(20)
                ->get();
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getCitiesByState(Request $request)
    {
        try {

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);


            $query = City::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->state_id, function ($q, $term) {
                $q->whereHas('state', function ($q) use ($term) {
                    $q->where('id', $term);
                });
            }, function ($q) {
                $q->whereNull('state_id');
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('name', 'ILIKE', "%$term%");
                })
                ->with('state:id,uuid,name')
                ->select(['id', 'uuid', 'name', 'state_id']);

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->with('state:id,uuid,name')
                        ->select(['id', 'uuid', 'name', 'state_id'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = CityMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Cities retrieved successfully');
            } else {
                $data = $query->get();
                $dataResource = CityMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Cities retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getCities(Request $request)
    {
        try {
            $data = City::when($request->state_id, function ($q, $term) {
                $q->whereHas('state', function ($q) use ($term) {
                    $q->where('id', $term);
                });
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('name', 'ILIKE', "%$term%");
                })
                ->select(['id', 'name'])
                ->limit(20)
                ->get();
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getNationalities(Request $request)
    {
        try {
            $data = Country::when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->get();
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getTypes(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $request->validate([
                'model' => 'nullable|string'
            ]);
            $module = null;
            if ($request->model) {
                $module = Module::where('name', $request->model)->firstOrFail();
            }
            $query = Type::query();
            $query->where('active', true);
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->when($module->model ?? false, function ($q, $model) {
                    $q->where('model', $model);
                })
                ->with('parent');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->with('parent')
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = TypeMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Types retrieved successfully');
            } else {
                $data = $query->get();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->with('parent')
                        ->get();
                    $data = $data->merge($additionalData);
                }
                $dataResource = TypeMiniResource::collection($data);
                return $this->sendDataResponse($dataResource, message: 'Types retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getListingConstants()
    {
        try {
            // Access the LISTING_STATES constant
            $listingStates = Listing::LISTING_STATES;

            // Access the LISTING_STATUSES constant
            $listingStatuses = Listing::LISTING_STATUSES;

            // Prepare the response data
            $responseData = [
                'listing_states' => $listingStates,
                'listing_statuses' => $listingStatuses,
            ];

            // Return the response as JSON
            return $this->sendDataResponse($responseData);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getListingStatuses(Request $request)
    {
        try {
            $statuses = Listing::LISTING_STATUSES;
            return $this->sendDataResponse($statuses);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getListingStates(Request $request)
    {
        try {
            $states = Listing::LISTING_STATES;
            return $this->sendDataResponse($states);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getMediums(Request $request)
    {
        try {
            $request->validate([
                'model' => 'nullable|string'
            ]);
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            if ($request->model) {
                $module = Module::where('name', $request->model)->firstOrFail();
            }

            $query = Medium::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->when($module->model ?? false, function ($q, $model) {
                    $q->where('model', $model);
                })
                ->orderBy('display_order', 'asc');

            if ($isPaginated) {
                $paginator = $query->paginate($perPage, ['*'], 'page', $page);

                $items = collect($paginator->items());

                if ($request->additionalData) {
                    $additionalData = $additionalQuery
                        ->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->get();

                    $items = $items->merge($additionalData);
                }

                $dataResource = MediumMiniResource::collection($items);
                return $this->sendDataResponse($dataResource, message: 'Mediums retrieved successfully');
            } else {
                $data = $query->get();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])->get();
                    $data = $data->merge($additionalData);
                }
                $dataResource = MediumMiniResource::collection($data);
                return $this->sendDataResponse($dataResource, message: 'Mediums retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getViews(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = View::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->orderBy('display_order', 'asc')
                ->select('id', 'uuid', 'name', 'slug');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalProjects = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'name', 'slug'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalProjects);
                }
                $dataResource = ViewMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Views retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = ViewMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Views retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getAmenities(Request $request)
    {
        try {

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Amenity::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->orderBy('display_order', 'asc')
                ->select('id', 'uuid', 'name', 'slug', 'display_order', 'type_id')
                ->with('type:id,name');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->with('type:id,name')
                        ->select('id', 'uuid', 'name', 'slug', 'display_order', 'type_id')
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = AmenityMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Amenities retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = AmenityMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Amenities retrieved successfully');
            }

            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getModels(Request $request)
    {
        try {
            $request->validate([
                'model' => 'nullable|string'
            ]);

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Module::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->orderBy('display_order', 'asc');


            if ($isPaginated) {
                $paginator = $query->paginate($perPage, ['*'], 'page', $page);

                $items = collect($paginator->items());

                if ($request->additionalData) {
                    $additionalData = $additionalQuery
                        ->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->get();

                    $items = $items->merge($additionalData);
                }

                $dataResource = ModelMiniResource::collection($items);
                return $this->sendDataResponse($dataResource, message: 'Models retrieved successfully');
            } else {
                $data = $query->get();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])->get();
                    $data = $data->merge($additionalData);
                }
                $dataResource = ModelMiniResource::collection($data);
                return $this->sendDataResponse($dataResource, message: 'Models retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getSources(Request $request)
    {
        try {
            $request->validate([
                'model' => 'nullable|string'
            ]);

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            if ($request->model) {
                $module = Module::where('name', $request->model)->firstOrFail();
            }

            $query = Source::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->when($module->model ?? false, function ($q, $model) {
                    $q->where('model', $model);
                })
                ->orderBy('display_order', 'asc');


            if ($isPaginated) {
                $paginator = $query->paginate($perPage, ['*'], 'page', $page);

                $items = collect($paginator->items());

                if ($request->additionalData) {
                    $additionalData = $additionalQuery
                        ->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->get();

                    $items = $items->merge($additionalData);
                }

                $dataResource = SourceMiniResource::collection($items);
                return $this->sendDataResponse($dataResource, message: 'Sources retrieved successfully');
            } else {
                $data = $query->get();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])->get();
                    $data = $data->merge($additionalData);
                }
                $dataResource = SourceMiniResource::collection($data);
                return $this->sendDataResponse($dataResource, message: 'Sources retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getCategories(Request $request)
    {
        try {
            $request->validate([
                'model' => 'nullable|string'
            ]);
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            if ($request->model) {
                $module = Module::where('name', $request->model)->firstOrFail();
            }
            $query = Category::query();
            $additionalQuery = $query->clone();

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->when($module->model ?? false, function ($q, $model) {
                $q->where('model', $model);
            })
                ->orderBy('display_order', 'asc')
                ->with('type:id,name');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])->get();
                    $mergedData = $mergedData->merge($additionalData);
                }

                $dataResource = CategoryMiniResource::collection($mergedData);
                return $this->sendDataResponse($dataResource, message: 'Categories retrieved successfully');
            } else {
                $data = $query->get();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])->get();
                    $data = $data->merge($additionalData);
                }

                $dataResource = CategoryMiniResource::collection($data);
                return $this->sendDataResponse($dataResource, message: 'Categories retrieved successfully');
            }
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getManagerUsers(Request $request)
    {
        try {
            $authUser = auth()->user();

            $is_paginated = filter_var($request->is_paginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $data = $this->userListPermission->getUsersQuery($authUser, $request);
            $additionalQuery = $data->clone();

            $managerIds = User::select('parent_id')->distinct()->pluck('parent_id')->toArray();

            $query = $data->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->when($managerIds, function ($query, $managerIds) {
                $query->whereIn('id', $managerIds);
            })
                ->select(['id', 'uuid', 'name', 'email', 'thumbnail_image_path', 'parent_id', 'department_type']);

            if ($is_paginated) {
                $users = $query->paginate($perPage, ['*'], 'page', $page);

                $mergedData = $users->getCollection();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->select(['id', 'uuid', 'name', 'email', 'thumbnail_image_path', 'parent_id', 'department_type'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }

                $usersResource = UserMiniResource::collection($mergedData);
                return $this->sendDataResponse($usersResource);
            } else {
                $users = $query->get();
                return response()->json($users);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong!',
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ], 500);
        }
    }

    public function getUsers(Request $request)
    {
        try {

            $authUser = auth()->user();
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);


            $query = User::query();
            $additionalQuery = $query->clone();

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->when($request->entity_id, function ($q, $entityId) {
                    $q->whereHas('entities', function ($q) use ($entityId) {
                        $q->where('entities.id', $entityId);
                    });
                })->when($request->entity, function ($q, $entity) {
                    $q->whereHas('entities', function ($q) use ($entity) {
                        $q->where('slug', $entity);
                    });
                })

                ->with('parent:id,name')
                ->select(['id', 'uuid', 'name', 'email', 'active', 'parent_id']);

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->with('parent:id,name')
                        ->select(['id', 'uuid', 'name', 'email', 'active', 'parent_id'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = UserMiniResource::collection($mergedData);

                return $this->sendDataResponse($dataResource, message: 'Users retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = UserMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Users retrieved successfully');
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong!',
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ], 500);
        }
    }

    public function getLeads(Request $request)
    {
        try {
            $authUser = auth()->user();
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = Lead::query();
            $additionalQuery = $query->clone();

            $query = $query
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('name', 'ILIKE', "%{$term}%");
                })
                ->when($request->entity_id, function ($q, $entityId) {
                    $q->whereHas('entities', function ($q) use ($entityId) {
                        $q->where('entities.id', $entityId);
                    });
                })
                ->when($request->entity, function ($q, $entity) {
                    $q->whereHas('user.entities', function ($q) use ($entity) {
                        $q->where('slug', $entity);
                    });
                })
                ->select(['id', 'uuid', 'name', 'email', 'active']);


            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])

                        ->select(['id', 'uuid', 'name', 'email', 'active'])
                        ->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = LeadMiniResource::collection($mergedData);
            } else {

                $dataResource =  LeadMiniResource::collection($query->get());
            }


            return $this->sendDataResponse($dataResource, message: 'Users retrieved successfully');
        } catch (\Exception $e) {
            Log::info('Error occurred while retrieving leads:', [
                'message' => 'getLeads Something went wrong!',
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ], 500);
            return response()->json([
                'message' => 'Something went wrong!',
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ], 500);
        }
    }

    public function getAllUsers(Request $request)
    {
        try {
            $request->validate([
                'entity' => 'nullable|exists:entities,slug',
                'not_include' => 'nullable|exists:users,uuid'
            ]);
            $entity = Entity::where('slug', $request->entity)->where('active', 1)->first();

            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);


            $data = User::where(function ($q) use ($entity, $superAdmin) {
                $q->whereHas('entities', function ($q) use ($entity) {
                    $q->where('entities.id', $entity->id);
                })->when($superAdmin, function ($q) {
                    $q->orWhereHas('roles', function ($q) {
                        $q->where('roles.name', 'Super Admin');
                    });
                }, function ($q) {
                    $q->whereDoesntHave('roles', function ($q) {
                        $q->where('roles.name', 'Super Admin');
                    });
                });
            });
            $data = $data->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->when($request->not_include, function ($q, $notInclude) {
                $q->where('uuid', '<>', $notInclude);
            })
                ->with('parent:id,name')
                ->select(['id', 'uuid', 'name', 'email', 'thumbnail_image_path', 'parent_id'])
                ->paginate($perPage, ['*'], 'page', $page);
            return $this->sendDataResponse($data);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong!',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function getParentUsers(Request $request)
    {
        try {
            $authUser = auth()->user();
            $request->validate([
                'entity' => 'required|exists:entities,slug'
            ]);
            $entity = Entity::where('slug', $request->entity)->where('active', 1)->first();
            $data = $this->userViewPermission->getUsersQuery($authUser, $entity->id);
            $data = $data->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->whereHas('children')
                ->select(['id', 'uuid', 'name'])
                ->limit(50)
                ->get();
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getActivityLogs(Request $request)
    {
        $request->validate([
            'subject_type' => 'required|string',
            'subject_id' => 'required'
        ]);
        try {
            if (Gate::denies("Activity Logs View")) {
                return $this->sendPermissionDenied();
            }
            $data = Activity::when($request->subject_type, function ($q, $subject_type) {
                $q->where('subject_type', "$subject_type");
            })
                ->when($request->subject_id, function ($q, $subject_id) {
                    $q->where('subject_id', "$subject_id");
                })
                ->orderBy('created_at', 'desc')
                ->paginate(5);
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getUserActivityLogs(Request $request)
    {
        $request->validate([
            'uuid' => 'required|exists:users,uuid',
        ]);
        try {
            if (Gate::denies("Activity Logs View")) {
                return $this->sendPermissionDenied();
            }

            $user = User::where('uuid', $request->uuid)->firstOrFail();
            $data = Activity::when($user->id, function ($q, $id) {
                $q->where('causer_id', $id);
            })
                ->orderBy('created_at', 'desc')
                ->paginate(5);
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getContactActivityLogs(Request $request)
    {
        $request->validate([
            'uuid' => 'required|exists:contacts,uuid',
            'term' => 'nullable|string',
            'created_at' => 'nullable|date_format:Y-m-d'
        ]);
        try {
            if (Gate::denies("Activity Logs View")) {
                return $this->sendPermissionDenied();
            }

            $contact = Contact::where('uuid', $request->uuid)->firstOrFail();
            $data = Activity::when($contact->id, function ($q, $id) {
                $q->where('subject_id', $id)->where('subject_type', 'App\Models\Contact');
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
                ->paginate(10);
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function uploadMedia(Request $request)
    {
        try {
            $request->validate([
                "entity" => "nullable|exists:entities,slug",
                'images' => 'required|array',
                'images.*' => 'required|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp',
                'path' => 'required|string|max:255',
                'thumbnail' => 'nullable|boolean',
            ]);
            $filesArray = array();
            $watermarkImage = null;
            $watermarkPosition = null;

            if ($request['entity']) {
                $entity = Entity::where('slug', $request['entity'])->first();
            } else {
                $entity = Entity::where('id', 1)->first();
            }


            foreach ($request['images'] as $image) {
                $file = $image;
                $extension = $file->getClientOriginalExtension();

                // Generate a unique filename
                $filename = $file->getClientOriginalName() . uniqid();
                $basePath = env("BASE_FILES_PATH", "");
                $path = $data['path'] ?? 'aro-test/upload';
                $path = $basePath . '/' . $path;
                // Check the file extension and call the appropriate function
                if (in_array($extension, ['pdf', 'PDF', 'xlsx', 'svg', 'xls', 'docx'])) {
                    // Call the function to handle PDF and XLSX files
                    $files = $this->uploadDocument($file, $path);

                    $filesArray[] = $files['files'];
                } else {
                    // Call the function to handle image files
                    $files = $this->saveImageWithVersions($file, $path, $filename, entitySlug: $entity->slug, thumbnail: true, watermark: $watermarkImage, watermarkPosition: $watermarkPosition);

                    $filesArray[] = $files['files'];
                }
            }

            if ($filesArray) {
                return $this->sendDataResponse($filesArray);
            } else {
                return $filesArray;
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getRelatedEntities(Request $request)
    {
        $request->validate([
            'entity' => 'required|exists:entities,slug',
        ]);

        try {
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)
                ->where('active', true)
                ->when(!$superAdmin, function ($q) {
                    $q->whereHas('users', function ($q) {
                        $q->where('users.id', auth()->id());
                    });
                })
                ->firstOrFail();
            $relatedData = $entity->relatedData();
            return $this->sendDataResponse($relatedData);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getEntities(Request $request)
    {

        try {
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');

            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query =  Entity::query();
            $additionalQuery = (clone $query);

            $query = $query->where('active', true)
                ->when(!$superAdmin, function ($q) {
                    $q->whereHas('users', function ($q) {
                        $q->where('users.id', auth()->id());
                    });
                });
            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('uuid', $request->additionalData)->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = EntityMiniResource::collection($mergedData);
                return $this->sendDataResponse($dataResource,  message: 'Entities retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = EntityMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Entities retrieved successfully');
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getDevelopers(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query =  Developer::query();
            $additionalQuery = (clone $query);

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->orderBy('display_order', 'asc');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', $request->additionalData)->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = DeveloperMiniResource::collection($mergedData);
                return $this->sendDataResponse($dataResource,  message: 'Developers retrieved successfully');
            } else {

                $data = $query->get();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', $request->additionalData)->get();
                    $data = $data->merge($additionalData);
                }
                $dataResource = DeveloperMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Developers retrieved successfully');
            }
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getOfferingTypes(Request $request)
    {
        try {
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query =  OfferingType::query();
            $additionalQuery = (clone $query);

            $query = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })->orderBy('display_order', 'asc');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', $request->additionalData)->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = OfferingTypeMiniResource::collection($mergedData);
                return $this->sendDataResponse($dataResource, 'Offering Types retrieved successfully');
            } else {

                $data = $query->get();
                $dataResource = OfferingTypeMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'Offering Types retrieved successfully');
            }
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getStatuses(Request $request)
    {
        try {

            $request->validate([
                'model' => 'nullable|string'
            ]);
            if ($request->model) {
                $module = Module::where('name', $request->model)->firstOrFail();
            }
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query =  Status::query();
            $additionalQuery = (clone $query);

            $query = $query->when($module->model ?? false, function ($q, $model) {
                $q->where('model', $model);
            })
                ->with('parent')->when($request->searchTerm, function ($q, $term) {
                    $q->where('name', 'ILIKE', "%$term%");
                })->orderBy('display_order', 'asc');

            if ($isPaginated) {
                $data = $query->paginate($perPage, ['*'], 'page', $page);
                $mergedData = $data->getCollection();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', $request->additionalData)->get();
                    $mergedData = $mergedData->merge($additionalData);
                }
                $dataResource = StatusMiniResource::collection($mergedData);
                return $this->sendDataResponse($dataResource, 'statuses retrieved successfully');
            } else {
                $data = $query->get();

                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', $request->additionalData)->get();
                    $mergedData = $data->merge($additionalData);
                }

                $dataResource = StatusMiniResource::collection($data);

                return $this->sendDataResponse($dataResource, message: 'statuses retrieved successfully');
            }
            return response()->json($data);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    public function getLocations(Request $request)
    {

        try {
            $authUser = auth()->user();
            $isPaginated = filter_var($request->isPaginated, FILTER_VALIDATE_BOOLEAN) ?? false;
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);


            $query = Location::query();
            $additionalQuery = $query->clone();


            $locations = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%")
                    ->orderByRaw("CASE WHEN name ILIKE ? THEN 0 ELSE 1 END", [$term]);
            })
                ->when($request->level, function ($q, $level) {
                    $q->where('level', ">", $level);
                })
                ->with('parent');
            if ($isPaginated) {
                $paginator = $query->paginate($perPage, ['*'], 'page', $page);

                $items = collect($paginator->items());

                if ($request->additionalData) {
                    $additionalData = $additionalQuery
                        ->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])
                        ->get();

                    $items = $items->merge($additionalData);
                }

                $locationResource = LocationMiniResource::collection($items);
                return $this->sendDataResponse($locationResource, message: 'Locations retrieved successfully');
            } else {
                $data = $locations->get();
                if ($request->additionalData) {
                    $additionalData = $additionalQuery->whereIn('id', is_array($request->additionalData) ? $request->additionalData : [])->get();
                    $data = $data->merge($additionalData);
                }
                $locationResource = LocationMiniResource::collection($data);
                return $this->sendDataResponse($locationResource, message: 'Locations retrieved successfully');
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getSettings()
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Settings View')) {
                return $this->sendPermissionDenied();
            }
            $settings = Setting::all();
            return $this->sendDataResponse($settings);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function saveSettings()
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Settings Update')) {
                return $this->sendPermissionDenied();
            }
            $settings = request()->all();
            setting($settings)->save();

            $data = Setting::all();
            return $this->sendDataResponse($data);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getUserByType(Request $request)
    {

        try {
            $request->validate([
                'type' => 'required|in:Create,Edit',
                'module' => 'required',
            ]);
            $authUser = auth()->user();
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            // $query = $this->getUserQueryByType->getUserQuery($authUser, $request->type, $request->module);
            $query = User::query();
            $additionalQuery = $query->clone();

            $deparment_type = $request->input('department_type', null);
            $zone_id = $request->input('zone_id');
            $request->input('zone_id', null);
            $parent_id = $request->input('parent_id');
            $request->input('parent_id', null);
            $roles = $request->input('roles');
            $request->input('roles', null);
            $only_exclusive = $request->input('only_exclusive', null);

            $data = $query->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->when($request->ignore_users, function ($q, $ignore) {
                    $q->whereNotIn('uuid', $ignore);
                })
                ->when($zone_id, function ($q) use ($zone_id) {
                    $q->where('zone_id', $zone_id);
                })
                ->when($deparment_type, function ($q) use ($deparment_type) {
                    $q->where('department_type', $deparment_type);
                })
                ->when($parent_id, function ($q) use ($parent_id) {
                    $q->where('parent_id', $parent_id);
                })
                ->when($only_exclusive, function ($q) use ($only_exclusive) {
                    $q->where('department_type', 'Exclusive');
                })
                ->when($roles, function ($q) use ($roles) {
                    $q->whereHas('roles', function ($q) use ($roles) {
                        $q->whereIn('name', $roles);
                    });
                })
                ->select(['id', 'uuid', 'name', 'active', 'thumbnail_image_path', 'email', 'parent_id', 'department_type'])->with(['parent:id,uuid,name,thumbnail_image_path,email'])
                ->where('active', true)
                ->paginate($perPage, ['*'], 'page', $page);


            $mergedData = $data->getCollection();
            if ($request->additionalData) {
                $additionalData = $additionalQuery->whereIn('uuid', is_array($request->additionalData) ? $request->additionalData : [])
                    ->select(['id', 'uuid', 'name', 'active', 'thumbnail_image_path', 'email', 'parent_id', 'department_type'])->with(['parent:id,uuid,name,thumbnail_image_path,email'])
                    ->where('active', true)
                    ->get();
                $mergedData = $mergedData->merge($additionalData);
            }

            return $this->sendDataResponse($mergedData);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getUserTelegramUserName(Request $request)
    {


        try {
            $request->validate([
                'user_id' => 'required|exists:users,id',
            ]);
            //  $user = User::find($request->user_id);
            $user = DB::table('users')->where('id', $request->user_id)->first();
            if ($user->tg_chat_id != '') {
                $telegram_username = $this->getTelegramUsername($user->tg_chat_id);
            } else {
                $telegram_username = '';
            }
            $data = [
                'user' => $user->name,
                'telegram_username' => $telegram_username,
                'chat_id' => $user->tg_chat_id
            ];
            return $this->sendDataResponse($data);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getZones(Request $request)
    {
        try {

            $zones = Zone::when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->get();
            return $this->sendDataResponse($zones);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
