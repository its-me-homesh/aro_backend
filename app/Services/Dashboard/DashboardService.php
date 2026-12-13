<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Str;

use App\Models\Lead;
use App\Models\Listing;
use App\Models\User;
use App\Models\Status;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// Services
use App\Services\User\UserService;
use App\Services\Listing\ListingService;
use App\Services\Lead\LeadService;

class DashboardService
{
    protected $userService;
    protected $listingService;
    protected $leadService;

    public function __construct(
        UserService $userService,
        ListingService $listingService,
        LeadService $leadService,
    ) {
        $this->userService = $userService;
        $this->listingService = $listingService;
        $this->leadService = $leadService;
    }

    private function getLeadOverviewData($request, $entityId): array
    {
        $authUser = auth()->user();
        $entityId = getAuthorizedEntityId($request, $authUser);
        $query = $this->leadService->getLeadsQuery($authUser, $request, $entityId);

        $query = $query->with('status')
            ->when(!empty($entityId), fn($q) => $q->where('entity_id', $entityId))
            ->when(!empty($request['start_date']), fn($q) => $q->whereDate('created_at', '>=', $request['start_date']))
            ->when(!empty($request['end_date']), fn($q) => $q->whereDate('created_at', '<=', $request['end_date']));

        $totalQuery = clone $query;

        // Group leads by status ID to reduce duplicated status info lookups
        $statusGroups = (clone $query)
            ->get()
            ->groupBy(fn($lead) => $lead->status_id ?? 0);

        // Prepare result with name, count, color, icon
        $statusCounts = $statusGroups->map(function ($group) {
            $status = $group->first()->status;

            return [
                'name' => $status->name ?? 'Unknown',
                'count' => $group->count(),
                'color' => $status->color_code ?? null,
                'icon' => $status->icon ?? null,
            ];
        });

        return [
            'total' => $totalQuery->count(),
            'status' => $statusCounts->values(), // optional: ->keyBy('name') if you want associative by name
        ];
    }
    
    private function getListingOverviewData($request, $entityId)
    {
        $authUser = auth()->user();
        $entityId = getAuthorizedEntityId($request, $authUser);

        $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);

        $query = $query->when(!empty($request['start_date']), fn($q) => $q->whereDate('created_at', '>=', $request['start_date']))
            ->when(!empty($request['end_date']), fn($q) => $q->whereDate('created_at', '<=', $request['end_date']));

        $total = (clone $query)->count();

        // Join with statuses table on string-based status match
        $listings = (clone $query)
            ->select('listings.status', DB::raw('COUNT(*) as count'))
            ->groupBy('listings.status')
            ->get();

        $statusesMeta = Status::where('model', Listing::class)
            ->select('name', 'color_code', 'icon')
            ->get()
            ->keyBy('name');

        // Format response with merged count + metadata
        $statusCounts = $listings->map(function ($row) use ($statusesMeta) {
            $meta = $statusesMeta[$row->status] ?? null;

            return [
                'name' => $row->status ?? 'Unknown',
                'count' => $row->count,
                'color' => $meta->color_code ?? '#9CA3AF',
                'icon' => $meta->icon ?? 'tabler-help-circle',
            ];
        });

        return [
            'total' => $total,
            'status' => $statusCounts,
        ];
    }

    private function getUserOverviewData($request, $entityId): array
    {

        $authUser = auth()->user();
        $entityId = getAuthorizedEntityId($request, $authUser);
        $query = $this->userService->getUsersQuery($authUser, $request, $entityId);
        $query = $query
            ->when(!empty($request['start_date']), fn($q) => $q->whereDate('created_at', '>=', $request['start_date']))
            ->when(!empty($request['end_date']), fn($q) => $q->whereDate('created_at', '<=', $request['end_date']));

        $totalQuery = clone $query;
        $superAdminQuery = clone $query;
        $adminQuery = clone $query;
        $decisionMakerQuery = clone $query;
        $agentQuery = clone $query;

        return [
            'total' => $totalQuery->count(),
            'super_admin' => $superAdminQuery->whereHas('roles', fn($q) => $q->whereIn('name', ['Super Admin']))->count(),
            'admin' => $adminQuery->whereHas('roles', fn($q) => $q->whereIn('name', ['Admin']))->count(),
            'decision_maker' => $decisionMakerQuery->whereHas('roles', fn($q) => $q->whereIn('name', ['Decision Maker']))->count(),
            'agent' => $agentQuery->whereHas('roles', fn($q) => $q->whereIn('name', ['Agent']))->count(),
            'other' => $query->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Admin', 'Decision Maker', 'Agent']);
            })->get(),
        ];
    }
    /*
    public function getMonthWiseListingData($request,$entityId): array
    {
        $authUser = auth()->user();
        $entityId = getAuthorizedEntityId($request, $authUser);
        

        $statuses = Status::where('model', \App\Models\Listing::class)
            ->select('id', 'name', 'color_code', 'icon')
            ->get();

        $result = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->subMonths($i)->startOfMonth();
            $monthLabel = $monthStart->format('M Y');

            $statusCounts = [];

            foreach ($statuses as $status) {
                $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);

                $count = $query->where('status', $status->name)
                    ->whereMonth('created_at', $monthStart->month)
                    ->whereYear('created_at', $monthStart->year)
                    ->count();

                $statusCounts[] = [
                    'code' => $status->id,
                    'name' => $status->name,
                    'color_code' => $status->color_code ?? '#9CA3AF',
                    'icon' => $status->icon ?? 'tabler-circle',
                    'count' => $count,
                ];
            }

            $result[] = [
                'month' => $monthLabel,
                'statuses' => $statusCounts,
            ];
        }

        return $result;
    }
    */

    public function getMonthWiseListingData($request, $entityId): array
    {
        $authUser = auth()->user();
        $entityId = getAuthorizedEntityId($request, $authUser);

        $statuses = Status::where('model', \App\Models\Listing::class)
            ->select('id', 'name', 'color_code', 'icon')
            ->get();

        // Determine date range
        $startDate = !empty($request['start_date'])
            ? Carbon::parse($request['start_date'])->startOfMonth()
            : Carbon::now()->subMonths(5)->startOfMonth();

        $endDate = !empty($request['end_date'])
            ? Carbon::parse($request['end_date'])->endOfMonth()
            : Carbon::now()->endOfMonth();

        $months = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $months[] = $current->copy();
            $current->addMonth();
        }

        $result = [];

        foreach ($months as $month) {
            $monthLabel = $month->format('M Y');
            $statusCounts = [];

            foreach ($statuses as $status) {
                $query = $this->listingService->getListingsQuery($authUser, $request, $entityId);

                $count = $query
                    ->where('status', $status->name)
                    ->whereMonth('created_at', $month->month)
                    ->whereYear('created_at', $month->year)
                    ->count();

                $statusCounts[] = [
                    'code' => $status->id,
                    'name' => $status->name,
                    'color_code' => $status->color_code ?? '#9CA3AF',
                    'icon' => $status->icon ?? 'tabler-circle',
                    'count' => $count,
                ];
            }

            $result[] = [
                'month' => $monthLabel,
                'statuses' => $statusCounts,
            ];
        }

        return $result;
    }

    /*
    public function getMonthWiseLeadData($request, $entityId): array
    {
        $authUser = auth()->user();
        $entityId = getAuthorizedEntityId($request, $authUser);

        $statuses = Status::where('model', \App\Models\Lead::class)
            ->select('id', 'name', 'color_code', 'icon')
            ->get();

        $result = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->subMonths($i)->startOfMonth();
            $monthLabel = $monthStart->format('M Y');

            $statusCounts = [];

            foreach ($statuses as $status) {
                $query = $this->leadService->getLeadsQuery($authUser, $request, $entityId);

                $count = $query->where('status_id', $status->id)
                    ->whereMonth('created_at', $monthStart->month)
                    ->whereYear('created_at', $monthStart->year)
                    ->when($entityId, fn($q) => $q->where('entity_id', $entityId))
                    ->count();

                $statusCounts[] = [
                    'code' => $status->id,
                    'name' => $status->name,
                    'color_code' => $status->color_code ?? '#9CA3AF',
                    'icon' => $status->icon ?? 'tabler-circle',
                    'count' => $count,
                ];
            }

            $result[] = [
                'month' => $monthLabel,
                'statuses' => $statusCounts,
            ];
        }

        return $result;
    }
    */
    public function getMonthWiseLeadData($request, $entityId): array
    {
        $authUser = auth()->user();
        $entityId = getAuthorizedEntityId($request, $authUser);

        $statuses = Status::where('model', \App\Models\Lead::class)
            ->select('id', 'name', 'color_code', 'icon')
            ->get();

        // Determine start and end dates
        $startDate = !empty($request['start_date'])
            ? Carbon::parse($request['start_date'])->startOfMonth()
            : Carbon::now()->subMonths(($request->input('months', 6) - 1))->startOfMonth();

        $endDate = !empty($request['end_date'])
            ? Carbon::parse($request['end_date'])->endOfMonth()
            : Carbon::now()->endOfMonth();

        // Build list of months
        $months = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $months[] = $current->copy();
            $current->addMonth();
        }

        $result = [];

        foreach ($months as $month) {
            $monthLabel = $month->format('M Y');
            $statusCounts = [];

            // Base query for this month
            $baseQuery = $this->leadService->getLeadsQuery($authUser, $request, $entityId)
                ->whereMonth('created_at', $month->month)
                ->whereYear('created_at', $month->year);

            if ($entityId) {
                $baseQuery->where('entity_id', $entityId);
            }

            foreach ($statuses as $status) {
                $count = (clone $baseQuery)
                    ->where('status_id', $status->id)
                    ->count();

                $statusCounts[] = [
                    'code' => $status->id,
                    'name' => $status->name,
                    'color_code' => $status->color_code ?? '#9CA3AF',
                    'icon' => $status->icon ?? 'tabler-circle',
                    'count' => $count,
                ];
            }

            $result[] = [
                'month' => $monthLabel,
                'statuses' => $statusCounts,
            ];
        }

        return $result;
    }



    public function getData($request, $entityId): array
    {

        return [
            'lead_overview' => $this->getLeadOverviewData($request, $entityId),
            'listing_overview' => $this->getListingOverviewData($request, $entityId),
            'user_overview' => $this->getUserOverviewData($request, $entityId),
            'monthly_listings' => $this->getMonthWiseListingData($request, $entityId),
            'monthly_leads' => $this->getMonthWiseLeadData($request, $entityId),
        ];
    }
}
