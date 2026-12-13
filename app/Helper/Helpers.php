<?php

use Illuminate\Http\Request;
use App\Models\Approval;
use App\Models\Developer;
use App\Models\Location;
use App\Models\Entity;
use App\Models\User;
use App\Models\Deal;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Str;

/**
 * Get the IDs of all children of the given user.
 *
 * @param int $parentId The ID of the parent user.
 * @return array
 */
function getApp()
{
    return env('APP_NAME');
}
function getUserDirectChildrenIds($userId, $includeUserId = true)
{
    $users = \App\Models\User::where('parent_id', $userId)->when($includeUserId, function ($q) use ($userId) {
        $q->orWhere('id', $userId);
    })->pluck('id')->toArray();
    return $users;
}

function getDepartmentUserIds($departmentId)
{
    $users = \App\Models\User::where('department_id', $departmentId)->pluck('id')->toArray();
    return $users;
}

function getDepratmentUserIds($departmentId, $entityId)
{
    $users = \App\Models\User::where('department_id', $departmentId)->whereHas('entities', function ($q) use ($entityId) {
        $q->where('entities.id', $entityId)->where('entities.active', true);
    })->pluck('id')->toArray();
    return $users;
}

function getUserAllChildrenIds($userId, $includeUserId = true)
{


    if (auth()?->user()?->hasRole('Super Admin')) {
        return \App\Models\User::pluck('id')->toArray();
    } else {

        $user = \App\Models\User::find($userId);

        $arr = [];
        if ($includeUserId) {
            $arr[] = $userId;
        }
        renderUserChildren($user, $arr);
        return $arr;
    }
}
function renderUserChildren($user, &$arr = [])
{
    if ($user != null) {
        if ($user->children->isNotEmpty()) {
            foreach ($user->children ?? [] as $child) {
                if (!in_array($child->id, $arr)) {
                    $arr[] = $child->id;
                    $arr = renderUserChildren($child, $arr);
                }
            }
        }
    }
    return $arr;
}

function getEntityXmlListingsFlag($entityId){
    $entity = Entity::find($entityId);
    if($entity){
        $rawValue = $entity->fetch_listings_through_xml;
        return filter_var($rawValue, FILTER_VALIDATE_BOOLEAN);

    }
    return false;
}

function getAuthorizedEntityId(Request $request, $authUser)
{
    $superAdmin = $authUser->hasRole('Super Admin');
    $entitySlug = $request->input('entity');

    if ($superAdmin) {
        if ($entitySlug) {
            $entity = Entity::where('slug', $entitySlug)->first();
            if ($entity) {
                return $entity->id;
            }else{
                throw new HttpException(404, 'Entity not found.');
            }
        }else{
            return null;
        }
    }else{
        if (!$entitySlug) {
            throw ValidationException::withMessages([
                'entity' => ['The entity field is required'],
            ]);
        }

        $entity = Entity::where('slug', $entitySlug)
            ->where('active', true)
            ->whereHas('users', function ($q) use ($authUser) {
                $q->where('users.id', $authUser->id);
            })
            ->first();

        if (!$entity) {
            abort(403, "You don't have access to this entity.");
        }

        return $entity->id;
    }
}

function getAuthorizedEntityIds(Request $request, $authUser)
{
    $superAdmin = $authUser->hasRole('Super Admin');
    $entitySlugs = $request->input('entities'); // could be a single slug or array

    if (is_string($entitySlugs)) {
        $entitySlugs = [$entitySlugs]; // normalize to array
    }

    if ($superAdmin) {
        if (!$entitySlugs) {
            return null; // No restriction
        }

        $entities = Entity::whereIn('id', $entitySlugs)->pluck('id');
        if ($entities->isEmpty()) {
            throw new \Symfony\Component\HttpKernel\Exception\HttpException(404, 'Entity not found.');
        }

        return $entities->toArray();
    } else {
        if (empty($entitySlugs)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'entity' => ['The entity field is required'],
            ]);
        }

        $entities = Entity::whereIn('id', $entitySlugs)
            ->where('active', true)
            ->whereHas('users', function ($q) use ($authUser) {
                $q->where('users.id', $authUser->id);
            })
            ->pluck('id');

        if ($entities->isEmpty()) {
            abort(403, "You don't have access to any of the provided entities.");
        }

        return $entities->toArray();
    }
}


function resolveAccessibleEntity(string $slug)
{
    $authUser = auth()->user();
    $isSuperAdmin = $authUser->hasRole('Super Admin');

    return Entity::where('slug', $slug)
        ->where('active', true)
        ->when(!$isSuperAdmin, function ($q) use ($authUser) {
            $q->whereHas('users', function ($q) use ($authUser) {
                $q->where('users.id', $authUser->id);
            });
        })->first();
}

function extractLocationDetails($locationString)
{
    // Split string by comma and trim spaces
    $parts = array_map('trim', explode(',', $locationString));

    // Initialize the result array with default values
    $result = [
        'community_property' => null,
        'sub_community' => null,
        'community' => null,
        'city' => null,
    ];

    // Count the elements
    $count = count($parts);

    // If "UAE" is the last element, then the city is the second last element
    if ($parts[$count - 1] === 'UAE') {
        $result['city'] = $parts[$count - 2];
        $communityIndex = $count - 3; // Community is before the city
    } else {
        $result['city'] = $parts[$count - 1]; // Last element is the city
        $communityIndex = $count - 2; // Community is before the city
    }

    // Assign Community if exists
    if ($communityIndex >= 0) {
        $result['community'] = $parts[$communityIndex];
    }

    // Assign Sub Community (Before Community) if exists
    if ($communityIndex - 1 >= 0) {
        $result['sub_community'] = $parts[$communityIndex - 1];
    }

    // Assign Community Property (First element) ONLY if there are enough elements
    if ($communityIndex - 2 >= 0) {
        $result['community_property'] = $parts[0]; // First element
    }

    return $result;
}
if (!function_exists('createOrGetLocationFromListingXML')) {
    function createOrGetLocationFromListingXML($location_array)
    {
        try {
            $city_name = trim($location_array['city']);
            $city_slug = '/' . Str::slug(strtolower($city_name));
            $city = Location::where('name', $city_name)->orWhere('slug',$city_slug)->first() ?? null;
            if (empty($city) && !empty($city_name)) {
                    $city = Location::create([
                        'name' => $city_name,
                        'slug' => '/' . Str::slug(strtolower($location_array['city'])),
                        'level' => '2',
                        'full_path' => $city_name,
                        // 'alias_full_path' => $city_name,
                        'type_id' => '20',
                    ]);
            }
            $community_name = trim($location_array['community']);
            $community_slug = $city->slug . '/' . Str::slug(strtolower($community_name));
            $community = Location::where('name', $community_name)->orWhere('slug',$community_slug)->first() ?? null;

            if (empty($community) && !empty($community_name)) {
                    $community = Location::create([
                        'name' => $community_name,
                        'slug' => $community_slug,
                        'level' => '3',
                        'full_path' => $community_name . ', ' . $city->full_path,
                        // 'alias_full_path' => $community_name . ', ' . $city->alias_full_path,
                        'type_id' => '21',
                        'parent_id' => $city->id,
                    ]);

            }
            $sub_community_name = trim($location_array['sub_community']);
            $sub_comm_slug = $community->slug . '/' . Str::slug(strtolower($sub_community_name));
            $sub_community = Location::where('name', $sub_community_name)->orWhere('slug',$sub_comm_slug)->first() ?? null;
            if (empty($sub_community) && !empty($sub_community_name)) {
                    $sub_community = Location::create([
                        'name' => $sub_community_name,
                        'slug' => $sub_comm_slug,
                    'level' => '4',
                    'full_path' => $sub_community_name . ', ' . $community->full_path,
                    // 'alias_full_path' => $sub_community_name . ', ' . $community->alias_full_path,
                    'type_id' => '22',
                    'parent_id' => $community->id,
                ]);

            }
            $property_name = trim($location_array['property_name']);
            $build_slug = $sub_community->slug . '/' . Str::slug(strtolower($property_name));
            $building_tower = Location::where('name', $property_name)->orWhere('slug',$build_slug)->first() ?? null;

            if (empty($building_tower) && !empty($property_name)) {
                    $building_tower = Location::create([
                        'name' => $property_name,
                        'slug' => $build_slug,
                        'level' => '5',
                        'full_path' => $property_name . ', ' . $sub_community->full_path,
                        // 'alias_full_path' => $property_name . ', ' . $sub_community->alias_full_path,
                        'type_id' => '25',
                        'parent_id' => $sub_community->id,
                    ]);

            }

            return [
                'city_id' => $city->id ?? null,
                'community_id' => $community->id ?? null,
                'sub_community_id' => $sub_community->id ?? null,
                'building_tower_id' => $building_tower->id ?? null,
            ];
        } catch (Exception $e) {
            Log::info('Error creating location: ' . json_encode($location_array) . ' ' . $e->getMessage());
            return [
                'city_id' => null,
                'community_id' => null,
                'sub_community_id' => null,
                'building_tower_id' => null,
            ];
        }
    }
}

if (!function_exists('createOrGetLocationFromBayutListingXML')) {
    function createOrGetLocationFromBayutListingXML($location_array)
    {
        try {
            $city_name = trim($location_array['city']);
            $city_slug = '/' . Str::slug(strtolower($city_name));
            $city = Location::where('name', $city_name)->orWhere('slug',$city_slug)->first() ?? null;
            if (empty($city) && !empty($city_name)) {
                    $city = Location::create([
                        'name' => $city_name,
                        'slug' => '/' . Str::slug(strtolower($location_array['city'])),
                        'level' => '2',
                        'full_path' => $city_name,
                        // 'alias_full_path' => $city_name,
                        'type_id' => '20',
                    ]);
            }
            $community_name = trim($location_array['community']);
            $community_slug = $city->slug . '/' . Str::slug(strtolower($community_name));
            $community = Location::where('name', $community_name)->orWhere('slug',$community_slug)->first() ?? null;

            if (empty($community) && !empty($community_name)) {
                    $community = Location::create([
                        'name' => $community_name,
                        'slug' => $community_slug,
                        'level' => '3',
                        'full_path' => $community_name . ', ' . $city->full_path,
                        // 'alias_full_path' => $community_name . ', ' . $city->alias_full_path,
                        'type_id' => '21',
                        'parent_id' => $city->id,
                    ]);

            }
            $sub_community_name = trim($location_array['sub_community']);
            $sub_comm_slug = $community->slug . '/' . Str::slug(strtolower($sub_community_name));
            $sub_community = Location::where('name', $sub_community_name)->orWhere('slug',$sub_comm_slug)->first() ?? null;
            if (empty($sub_community) && !empty($sub_community_name)) {
                    $sub_community = Location::create([
                        'name' => $sub_community_name,
                        'slug' => $sub_comm_slug,
                    'level' => '4',
                    'full_path' => $sub_community_name . ', ' . $community->full_path,
                    // 'alias_full_path' => $sub_community_name . ', ' . $community->alias_full_path,
                    'type_id' => '22',
                    'parent_id' => $community->id,
                ]);

            }
            $property_name = trim($location_array['property_name']);
            $build_slug = $sub_community->slug . '/' . Str::slug(strtolower($property_name));
            $building_tower = Location::where('name', $property_name)->orWhere('slug',$build_slug)->first() ?? null;

            if (empty($building_tower) && !empty($property_name)) {
                    $building_tower = Location::create([
                        'name' => $property_name,
                        'slug' => $build_slug,
                        'level' => '5',
                        'full_path' => $property_name . ', ' . $sub_community->full_path,
                        // 'alias_full_path' => $property_name . ', ' . $sub_community->alias_full_path,
                        'type_id' => '25',
                        'parent_id' => $sub_community->id,
                    ]);

            }

            return [
                'city_id' => $city->id ?? null,
                'community_id' => $community->id ?? null,
                'sub_community_id' => $sub_community->id ?? null,
                'building_tower_id' => $building_tower->id ?? null,
            ];
        } catch (Exception $e) {
            Log::info('Error creating location: ' . json_encode($location_array) . ' ' . $e->getMessage());
            return [
                'city_id' => null,
                'community_id' => null,
                'sub_community_id' => null,
                'building_tower_id' => null,
            ];
        }
    }
}

if (!function_exists('createOrGetLocationFromPFListingXML')) {
    function createOrGetLocationFromPFListingXML($location_array)
    {
        try {
            $city_name = trim($location_array['city']);
            $city_slug = '/' . Str::slug(strtolower($city_name));
            $city = Location::where('name', $city_name)->orWhere('slug',$city_slug)->first() ?? null;
            if (empty($city) && !empty($city_name)) {
                    $city = Location::create([
                        'name' => $city_name,
                        'slug' => '/' . Str::slug(strtolower($location_array['city'])),
                        'level' => '2',
                        'full_path' => $city_name,
                        // 'alias_full_path' => $city_name,
                        'type_id' => '20',
                    ]);
            }
            $community_name = trim($location_array['community']);
            $community_slug = $city->slug . '/' . Str::slug(strtolower($community_name));
            $community = Location::where('name', $community_name)->orWhere('slug',$community_slug)->first() ?? null;

            if (empty($community) && !empty($community_name)) {
                    $community = Location::create([
                        'name' => $community_name,
                        'slug' => $community_slug,
                        'level' => '3',
                        'full_path' => $community_name . ', ' . $city->full_path,
                        // 'alias_full_path' => $community_name . ', ' . $city->alias_full_path,
                        'type_id' => '21',
                        'parent_id' => $city->id,
                    ]);

            }
            $sub_community_name = trim($location_array['sub_community']);
            $sub_comm_slug = $community->slug . '/' . Str::slug(strtolower($sub_community_name));
            $sub_community = Location::where('name', $sub_community_name)->orWhere('slug',$sub_comm_slug)->first() ?? null;
            if (empty($sub_community) && !empty($sub_community_name)) {
                    $sub_community = Location::create([
                        'name' => $sub_community_name,
                        'slug' => $sub_comm_slug,
                    'level' => '4',
                    'full_path' => $sub_community_name . ', ' . $community->full_path,
                    // 'alias_full_path' => $sub_community_name . ', ' . $community->alias_full_path,
                    'type_id' => '22',
                    'parent_id' => $community->id,
                ]);

            }
            $property_name = trim($location_array['property_name']);
            $build_slug = $sub_community->slug . '/' . Str::slug(strtolower($property_name));
            $building_tower = Location::where('name', $property_name)->orWhere('slug',$build_slug)->first() ?? null;

            if (empty($building_tower) && !empty($property_name)) {
                    $building_tower = Location::create([
                        'name' => $property_name,
                        'slug' => $build_slug,
                        'level' => '5',
                        'full_path' => $property_name . ', ' . $sub_community->full_path,
                        // 'alias_full_path' => $property_name . ', ' . $sub_community->alias_full_path,
                        'type_id' => '25',
                        'parent_id' => $sub_community->id,
                    ]);

            }

            return [
                'city_id' => $city->id ?? null,
                'community_id' => $community->id ?? null,
                'sub_community_id' => $sub_community->id ?? null,
                'building_tower_id' => $building_tower->id ?? null,
            ];
        } catch (Exception $e) {
            Log::info('Error creating location: ' . json_encode($location_array) . ' ' . $e->getMessage());
            return [
                'city_id' => null,
                'community_id' => null,
                'sub_community_id' => null,
                'building_tower_id' => null,
            ];
        }
    }
}
function renderUserParent($user, &$arr = [], $includeSelf = false)
{
    if ($user != null) {
        // Include the user's own ID if $includeSelf is true
        if ($includeSelf) {
            $arr[] = $user->id;
        }
        // Collect parent IDs
        if ($user->parent != null) {
            // Recursively collect parent IDs
            if (!in_array($user->parent->id, $arr)) {
                $arr[] = $user->parent->id;
                $arr = renderUserParent($user->parent, $arr, false);
            }
        }
    }
    return $arr;
}
function getUserParentOnly($userId)
{

    $user = \App\Models\User::find($userId);
    $arr = [];
    renderUserParent($user, $arr);

    return $arr;
}
function getUserChildrenIdsByID($userId, $includeUserId = true)
{

    $user = \App\Models\User::find($userId);
    $arr = [];
    if ($includeUserId) {
        $arr[] = $userId;
    }
    renderUserChildren($user, $arr);
    return $arr;
}

function getUserChildrenIdsOnly($userId)
{
    $user = \App\Models\User::find($userId);
    $arr = [];
    renderUserChildren($user, $arr);
    return $arr;
}

function convertToAssoc($collection, $key)
{
    $newCollection = [];
    foreach ($collection as $c) {
        $newCollection[$c[$key]] = $c;
    }
    return $newCollection;
}

function sanitizeString($filename)
{
    // Remove special characters and spaces, replace them with underscores
    $sanitized = preg_replace('/[^A-Za-z0-9\-_\.]/', '_', $filename);

    // Optionally, you can convert multiple underscores to a single underscore
    $sanitized = preg_replace('/_+/', '_', $sanitized);

    return $sanitized;
}

function getUpdatedData(
    $oldValues,
    $newValues,
    array $fieldsToCompare = [],
    array $fieldsToSkip = [],
    array $relationsToCompare = [],
    array $singularRelationsToCompare = []
) {
    $originalData = [];
    $newData = [];
    $relationChanges = [];
    if ($newValues['uuid'] === $oldValues['uuid']) {
        // If no specific fields are provided to compare, compare all fields
        $fields = $fieldsToCompare ?: array_keys($newValues);

        foreach ($fields as $field) {
            // Skip the fields that are in the fieldsToSkip array or in the relationsToCompare array
            if (in_array($field, $fieldsToSkip) || array_key_exists($field, $relationsToCompare) || array_key_exists($field, $singularRelationsToCompare)) {
                continue;
            }

            // Compare the fields, using array_key_exists to include null values
            if (array_key_exists($field, $newValues) && array_key_exists($field, $oldValues) && $newValues[$field] !== $oldValues[$field]) {
                $originalData[$field] = $oldValues[$field]; // Store the old value
                $newData[$field] = $newValues[$field]; // Store the new value
            }
        }

        // Handle many-to-many relationships
        foreach ($relationsToCompare as $relation => $relationDetails) {
            $model = $relationDetails['model']; // The model class (e.g., \App\Models\Amenity)
            $field = $relationDetails['field']; // The field to compare (e.g., 'name')

            // Get the old and new relation IDs
            $oldRelationIds = isset($oldValues[$relation]) ? array_column($oldValues[$relation], 'id') : [];
            $newRelationIds = isset($newValues[$relation]) ? $newValues[$relation] : [];

            // Fetch the names (or specified field) of the related entities for the old values, keyed by ID
            $oldRelationNames = $model::whereIn('id', $oldRelationIds)->pluck($field, 'id')->toArray();

            // Fetch the names (or specified field) of the related entities for the new values, keyed by ID
            $newRelationNames = $model::whereIn('id', $newRelationIds)->pluck($field, 'id')->toArray();

            // Determine if there are any changes
            if ($oldRelationNames !== $newRelationNames) {
                // Calculate added and removed items by comparing the IDs
                $added = array_diff_key($newRelationNames, $oldRelationNames);
                $removed = array_diff_key($oldRelationNames, $newRelationNames);

                $relationChanges[$relation] = [
                    'original' => $oldRelationNames, // "id" => "Value" pairs for original data
                    'new' => $newRelationNames,      // "id" => "Value" pairs for new data
                    'added' => $added,               // "id" => "Value" pairs for added items
                    'removed' => $removed,           // "id" => "Value" pairs for removed items
                ];
            }
        }


        // Handle singular relationships
        foreach ($singularRelationsToCompare as $field => $relationDetails) {
            $model = $relationDetails['model']; // The model class (e.g., \App\Models\Bed)
            $relationField = $relationDetails['field']; // The field to log (e.g., 'name')
            $relationName = $relationDetails['relationName']; // The field to log (e.g., 'name')

            $oldRelationId = $oldValues[$field] ?? null;
            $newRelationId = $newValues[$field] ?? null;

            $oldRelationName = $oldRelationId ? $model::where('id', $oldRelationId)->value($relationField) : null;
            $newRelationName = $newRelationId ? $model::where('id', $newRelationId)->value($relationField) : null;

            if ($oldRelationName !== $newRelationName) {
                $originalData[$relationName] = [
                    "id" => $oldRelationId,
                    "value" => $oldRelationName
                ];
                $newData[$relationName] = [
                    "id" => $newRelationId,
                    "value" => $newRelationName
                ];
            }
        }
    }

    return [
        'original' => $originalData,
        'new' => $newData,
        'relation_data' => $relationChanges,
    ];
}



function calculateNameMatchPercentage(string $name1, string $name2): float
{
    $nameParts1 = explode(' ', $name1);
    $nameParts2 = explode(' ', $name2);

    // Matching words in both directions
    $matchingWords1 = array_intersect($nameParts1, $nameParts2);
    $matchingWords2 = array_intersect($nameParts2, $nameParts1);

    // Calculate percentage match from both perspectives
    $percentage1 = count($nameParts1) > 0 ? (count($matchingWords1) / count($nameParts1)) * 100 : 0;
    $percentage2 = count($nameParts2) > 0 ? (count($matchingWords2) / count($nameParts2)) * 100 : 0;

    // Average both percentages for a balanced match
    return ($percentage1 + $percentage2) / 2;
}



function generateSlug(string $title, $model)
{
    $slug = \Illuminate\Support\Str::slug($title);
    $originalSlug = $slug;
    $count = 1;

    while ($model::withTrashed()->where('slug', $slug)->exists()) {
        $slug = $originalSlug . '-' . $count;
        $count++;
    }
    return $slug;
}

function getFileTypeByName($fileName)
{
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
    $pdfExtensions = ['pdf'];

    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (in_array($fileExtension, $imageExtensions)) {
        return 'image';
    } elseif (in_array($fileExtension, $pdfExtensions)) {
        return 'pdf';
    }
    return $fileExtension;
}


if (!function_exists('generateAlpha')) {

    function generateAlpha($length = 20)
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        // $random1 = rand(100, 999);
        $alphanumeric = $randomString;
        return $alphanumeric;
    }
}
if (!function_exists('sanitizePhoneNumber')) {
    function sanitizePhoneNumber($phoneNumber)
    {
        // Remove spaces, dashes, and special characters, keeping only numbers
        return preg_replace('/[^0-9]/', '', trim($phoneNumber));
    }
}
if (!function_exists('getSystemUser')) {
    function getSystemUserDetail()
    {
        return User::where('email', 'system@axcapital.ae')->first();
    }
}

if (!function_exists('formattedNumber')) {
    function formattedNumber($value, $decimal = 2)
    {
        if ($value === null || !is_numeric($value)) {
            return "-";
        }

        // Ensure the number is parsed and formatted with specified decimal places
        return number_format((float) $value, $decimal, '.', ',');
    }
}
