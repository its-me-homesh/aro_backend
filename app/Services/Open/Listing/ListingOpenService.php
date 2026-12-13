<?php

namespace App\Services\Open\Listing;

use App\Models\Listing;
use App\Models\User;

class ListingOpenService
{
    /**
     * Get the Listings based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getListingsQuery($request, $entityId)
    {
        if ($entityId) {
            $query = Listing::whereHas('entity', function ($q) use ($entityId) {
                $q->where('id', $entityId);
            });
        } else {
            $query = Listing::query();
        }

        $query = $query->when($request['with'] ?? null, function ($query, $with) {
            // Filter the relations that exist in the Listing model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Listing::class, $relation); // Check if the relation exists on the model
            })->toArray();
            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }

    public function viewListingQuery($request, $refNumber, $entityId)
    {
        if ($entityId) {
            $query = Listing::whereHas('entity', function ($q) use ($entityId) {
                $q->where('id', $entityId);
            });
        } else {
            $query = Listing::query();
        }

        $query->where('ref_number', $refNumber);

        $query = $query->when($request['with'] ?? null, function ($query, $with) {
            // Filter the relations that exist in the Listing model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Listing::class, $relation); // Check if the relation exists on the model
            })->toArray();

            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }
}
