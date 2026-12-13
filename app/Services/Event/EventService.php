<?php

namespace App\Services\Event;

use Spatie\Activitylog\Models\Activity;
use App\Models\Event;
use App\Models\User;
use App\Traits\FilesTrait;
use Exception;

class EventService
{
    public function EventsQuery(User $authUser, $request)
    {
        if ($authUser->hasRole('Super Admin')) {
            $query = Event::query();
        } elseif ($authUser->hasPermissionTo('Events List')) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            $query = Event::whereIn('created_by_id', $childrensIds);
        } else {
            $query = Event::where('id', 0);
        }
        $query = $query->select('events.*')->when($request['with'] ?? null, function ($query, $with) {
            // Filter the relations that exist in the Listing model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Event::class, $relation); // Check if the relation exists on the model
            })->toArray();

            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }
}