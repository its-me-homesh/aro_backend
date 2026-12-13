<?php

namespace App\Services\Listing;

use App\Http\Controllers\Api\Ajax\AjaxApiController;
use Illuminate\Http\Request;

class LocationService
{
    public function processLocation($locationData): array
    {
        $pathKey = $locationData['alias_full_path'] ?? $locationData['full_path'] ?? null;

        if (!$pathKey) {
            return [];
        }

        // Extract location from path
        $extracted = extractLocationDetails($pathKey);
        $locationInput = $extracted ?? [];

        $searchValue = $locationInput['community_property']
            ?? $locationInput['sub_community']
            ?? null;

        if (!$searchValue) {
            return [];
        }

        $request = new Request([
            'search' => $searchValue,
            'community_property' => isset($locationInput['community_property']),
            'sub_community' => !isset($locationInput['community_property']) && isset($locationInput['sub_community']),
        ]);

        // Fetch actual location data via Ajax controller
        $ajaxController = app(AjaxApiController::class);
        $response = $ajaxController->fetchPfLocationData($request);

        // Try to find a perfect match
        $validMatch = null;

        foreach ($response as $item) {
            $communityMatch = ($extracted['community'] ?? '') === ($item['community'] ?? '');
            $subCommunityMatch = ($extracted['sub_community'] ?? '') === ($item['sub_community'] ?? '');
            $communityPropertyMatch = ($extracted['community_property'] ?? '') === ($item['tower'] ?? '');

            if ($communityMatch && $subCommunityMatch && $communityPropertyMatch) {
                $validMatch = $item;
                break;
            }
        }

        // Use matched item or fall back to the first response
        $matchedLocation = $validMatch ?? $response[0] ?? [];

        // Set default fallback values
        $region = $matchedLocation['city'] ?? 'Dubai';
        $community = $matchedLocation['community'] ?? '';
        $subCommunity = $matchedLocation['sub_community'] ?? '';
        $communityProperty = $matchedLocation['tower'] ?? '';

        // Only show mismatches if no perfect match found
        $mismatches = [];

        if (!$validMatch) {
            if (($extracted['community'] ?? '') !== $community) {
                $mismatches['community'] = [
                    'expected' => $community,
                    'actual' => $extracted['community'] ?? null
                ];
            }

            if (($extracted['sub_community'] ?? '') !== $subCommunity) {
                $mismatches['sub_community'] = [
                    'expected' => $subCommunity,
                    'actual' => $extracted['sub_community'] ?? null
                ];
            }

            if (($extracted['community_property'] ?? '') !== $communityProperty) {
                $mismatches['community_property'] = [
                    'expected' => $communityProperty,
                    'actual' => $extracted['community_property'] ?? null
                ];
            }
        }

        return [
            'region' => $region,
            'community' => $community,
            'sub_community' => $subCommunity,
            'community_property' => $communityProperty,
            'mismatches' => $mismatches ? [$mismatches] : [],
            'ajax_response' => $response,
        ];
    }
}
