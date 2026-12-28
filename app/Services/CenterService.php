<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Center;
use App\Models\CenterUser;
use App\Models\Package;
use App\Models\Service;
use App\Models\CategoryService;
use App\Models\AppUser;
use App\Models\FavoriteCenter;
use App\Models\CenterReview;
use App\Services\PageService;
use App\Models\product;
use App\Services\AppNotificationService;   
use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Permission\PermissionRegistrar;

class CenterService
{
    // =========================================================================
    // BASIC
    // =========================================================================
    public function all()
    {
        return Center::withTrashed()->get();
    }

    public function find($id)
    {
        return Center::withTrashed()->find($id);
    }

    private function haversineDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    // =========================================================================
    // INCLUDES
    // =========================================================================
    /**
     * Parse the ?include=... query param into an allowlisted array.
     *
     * Examples:
     *   ?include=branches,packages
     *   ?include[]=branches&include[]=services
     *   (no include)  -> defaults to ['global_categories']
     */
    private function parseIncludes($request): array
    {
        $allowed = [
            'global_categories',
            'branches',
            'categories',
            'services',
            'packages',
            'about_us',
            'user_packages',
            'user_used_packages',
            'workers',      // only meaningful with categories/services
            'vacations',    // only meaningful with workers
            'reviews',
             'infos',     // only meaningful with categories/services
        ];

        if (!$request->has('include')) {
        
            return []; 
        }
        $raw   = $request->input('include');
        $items = is_array($raw) ? $raw : explode(',', (string) $raw);

        $items = array_map(fn($v) => strtolower(trim((string) $v)), $items);
        $items = array_values(array_intersect($items, $allowed));

        if (empty($items)) {
            return ['global_categories'];
        }

        // workers/vacations only make sense with categories or services
        if (in_array('workers', $items, true)
            && !array_intersect($items, ['categories', 'services'])) {
            $items = array_values(array_diff($items, ['workers', 'vacations']));
        }

        if (!$request->has('include')) {
            return ['global_categories'];   // good, keep it
        }

        if (!in_array('global_categories', $items, true)) {
            // global_categories is cheap (main DB) — keep it always on unless
            // the client explicitly asked for a very narrow include set.
            // Remove this block if you want it strictly opt-in.
        }

        return $items;
    }

    /**
 * Single center detail — same include semantics as the list endpoint.
 * Returns a ready-to-serialize array, or null if not found.
 */
    public function getCenterById($request, int $id): ?array
    {
        $includes = $this->parseIncludes($request);

        $query = Center::where('status', 'approve')
            ->where(function ($q) {
                $q->whereNull('expire_date')->orWhere('expire_date', '>', now());
            });

        if (in_array('global_categories', $includes, true)) {
            $query->with('globalCategories');
        }

        $center = $query->find($id);

        if (!$center) {
            return null;
        }

        $originalDb = Config::get('database.connections.mysql.database');
        $userId     = auth('center_api')->id();

        if ($center->database) {
            try {
                $this->hydrateCenterForList($center, $userId, $includes);

                // Serialize WHILE still on tenant DB so lazy-loaded translations
                // (branch_translations, service_translations, ...) resolve.
                $payload = json_decode(
                    \App\Http\Resources\CenterResource::make($center)->toJson(),
                    true
                );
            } catch (\Exception $e) {
                Log::warning('Center show hydrate failed', [
                    'center_id' => $center->id,
                    'database'  => $center->database,
                    'error'     => $e->getMessage(),
                ]);

                // still return base center so the client gets *something*
                $payload = json_decode(
                    \App\Http\Resources\CenterResource::make($center)->toJson(),
                    true
                );
            } finally {
                // *** critical: always put mysql back on the central DB ***
                $this->restoreMainDatabase($originalDb);
            }
        } else {
            $payload = json_decode(
                \App\Http\Resources\CenterResource::make($center)->toJson(),
                true
            );
        }

        $centerId = (int) $center->id;

        $favoriteIds = $this->favoriteCenterIdsForRequest($request, [$centerId]);
        $reviewStats = $this->reviewStatsForCenters([$centerId]);
        $myReviews   = $this->myReviewsForRequest($request, [$centerId]);

        $payload['is_favorite'] = in_array($centerId, $favoriteIds, true);
        $this->attachReviewFields($payload, $centerId, $reviewStats, $myReviews);

        return $payload;
    }


    // =========================================================================
    // LIST (with geo + search + filters)
    // =========================================================================
    public function getFilteredCenters($request)
    {
        $userLat    = $request->input('lat');
        $userLng    = $request->input('lng');
        $radius     = (float) $request->input('radius', 50);
        $search     = $request->filled('search') ? mb_strtolower(trim($request->search)) : null;
        $serviceName = $this->parseServiceNameFilter($request);
        $categoryId = $request->filled('category_id') ? (int) $request->category_id : null;
        $needsGeo   = $userLat !== null && $userLng !== null;

        $includes = $this->parseIncludes($request);

        $centersQuery = Center::where('status', 'approve')
            ->where(function ($q) {
                $q->whereNull('expire_date')->orWhere('expire_date', '>', now());
            })
            ->when($request->filled('rate'), function ($q) use ($request) {
                $q->where('rate', $request->rate);
            })
            ->when($request->filled('global_category_id'), function ($q) use ($request) {
                $q->whereHas('globalCategories', function ($q) use ($request) {
                    $q->where('global_categories.id', (int) $request->global_category_id);
                });
            });

        $this->applyIsFavoriteFilter($centersQuery, $request);

        if (in_array('global_categories', $includes, true)) {
            $centersQuery->with('globalCategories');
        }

        $centers = $centersQuery->get();

        // One batch tenant search across all tenant DBs (instead of N queries)
        $tenantSearchHits = $search
            ? $this->batchTenantSearch($centers, $search)
            : [];

        // Dedicated service-name filter (centers that offer matching services)
        $serviceNameHits = $serviceName
            ? $this->batchTenantServiceSearch($centers, $serviceName)
            : null;

        $matches = [];

        foreach ($centers as $center) {
            if (!$center->database) {
                continue;
            }

            try {
                $matched = $this->centerMatchesFilters(
                    $center,
                    $search,
                    $categoryId,
                    $needsGeo ? (float) $userLat : null,
                    $needsGeo ? (float) $userLng : null,
                    $radius,
                    $tenantSearchHits,
                    $serviceNameHits
                );

                if ($matched === false) {
                    continue;
                }

                $matches[] = [
                    'center'   => $center,
                    'distance' => $matched['distance'],
                ];
            } catch (\Exception $e) {
                // Skip broken tenant DBs
            }
        }

        if ($needsGeo) {
            usort($matches, function ($a, $b) {
                if ($a['distance'] === null && $b['distance'] === null) {
                    return 0;
                }
                if ($a['distance'] === null) {
                    return 1;
                }
                if ($b['distance'] === null) {
                    return -1;
                }
                return $a['distance'] <=> $b['distance'];
            });
        }

        $perPage     = (int) $request->input('per_page', 15);
        $page        = (int) $request->input('page', 1);
        $total       = count($matches);
        $offset      = ($page - 1) * $perPage;
        $pageMatches = array_slice($matches, $offset, $perPage);

        $filteredCenters = [];
        $originalDb      = Config::get('database.connections.mysql.database');
        $userId          = auth('center_api')->id();
        $pageCenterIds   = collect($pageMatches)->pluck('center.id')->map(fn ($id) => (int) $id)->all();
        $favoriteIds     = $this->favoriteCenterIdsForRequest($request, $pageCenterIds);
        $reviewStats     = $this->reviewStatsForCenters($pageCenterIds);
        $myReviews       = $this->myReviewsForRequest($request, $pageCenterIds);

        foreach ($pageMatches as $match) {
            $center = $match['center'];
            try {
                $this->hydrateCenterForList($center, $userId, $includes);

                // Serialize while still on tenant DB (nested translations lazy-load here)
                $centerData = json_decode(
                    \App\Http\Resources\CenterResource::make($center)->toJson(),
                    true
                );

                $centerData['distance'] = $match['distance'] !== null
                    ? round($match['distance'], 2)
                    : null;
                $centerData['is_favorite'] = in_array((int) $center->id, $favoriteIds, true);
                $this->attachReviewFields($centerData, (int) $center->id, $reviewStats, $myReviews);

                $filteredCenters[] = $centerData;
            } catch (\Exception $e) {
                Log::warning('Center list hydrate failed', [
                    'center_id' => $center->id ?? null,
                    'database'  => $center->database ?? null,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        $this->restoreMainDatabase($originalDb);

        return new LengthAwarePaginator(
            $filteredCenters,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    // =========================================================================
    // DETAIL (no geo)
    // =========================================================================
    public function getFilteredCentersDetail($request)
    {
        $search     = $request->filled('search') ? mb_strtolower(trim($request->search)) : null;
        $serviceName = $this->parseServiceNameFilter($request);
        $categoryId = $request->filled('category_id') ? (int) $request->category_id : null;

        $includes = $this->parseIncludes($request);

        $centersQuery = Center::where('status', 'approve')
            ->where(function ($q) {
                $q->whereNull('expire_date')->orWhere('expire_date', '>', now());
            })
            ->when($request->filled('rate'), function ($q) use ($request) {
                $q->where('rate', $request->rate);
            })
            ->when($request->filled('global_category_id'), function ($q) use ($request) {
                $q->whereHas('globalCategories', function ($q) use ($request) {
                    $q->where('global_categories.id', (int) $request->global_category_id);
                });
            });

        $this->applyIsFavoriteFilter($centersQuery, $request);

        if (in_array('global_categories', $includes, true)) {
            $centersQuery->with('globalCategories');
        }

        $centers = $centersQuery->get();

        // ---- Batch tenant search (same as list) ----
        $tenantSearchHits = $search
            ? $this->batchTenantSearch($centers, $search)
            : [];

        $serviceNameHits = $serviceName
            ? $this->batchTenantServiceSearch($centers, $serviceName)
            : null;

        $matches = [];

        foreach ($centers as $center) {
            if (!$center->database) {
                continue;
            }

            try {
                $matched = $this->centerMatchesFilters(
                    $center,
                    $search,
                    $categoryId,
                    null,
                    null,
                    null,
                    $tenantSearchHits,
                    $serviceNameHits
                );

                if ($matched === false) {
                    continue;
                }

                $matches[] = ['center' => $center, 'distance' => null];
            } catch (\Exception $e) {
                // Skip broken tenant DBs
            }
        }

        $perPage     = (int) $request->input('per_page', 15);
        $page        = (int) $request->input('page', 1);
        $total       = count($matches);
        $offset      = ($page - 1) * $perPage;
        $pageMatches = array_slice($matches, $offset, $perPage);

        $filteredCenters = [];
        $originalDb      = Config::get('database.connections.mysql.database');
        $userId          = auth('center_api')->id();
        $pageCenterIds   = collect($pageMatches)->pluck('center.id')->map(fn ($id) => (int) $id)->all();
        $favoriteIds     = $this->favoriteCenterIdsForRequest($request, $pageCenterIds);
        $reviewStats     = $this->reviewStatsForCenters($pageCenterIds);
        $myReviews       = $this->myReviewsForRequest($request, $pageCenterIds);

        foreach ($pageMatches as $match) {
            $center = $match['center'];
            try {
                $this->hydrateCenterForList($center, $userId, $includes);
                $centerData = json_decode(
                    \App\Http\Resources\CenterResource::make($center)->toJson(),
                    true
                );
                $centerData['is_favorite'] = in_array((int) $center->id, $favoriteIds, true);
                $this->attachReviewFields($centerData, (int) $center->id, $reviewStats, $myReviews);
                $filteredCenters[] = $centerData;
            } catch (\Exception $e) {
                Log::warning('Center detail hydrate failed', [
                    'center_id' => $center->id ?? null,
                    'database'  => $center->database ?? null,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        $this->restoreMainDatabase($originalDb);

        return new LengthAwarePaginator(
            $filteredCenters,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    // =========================================================================
    // FILTER MATCHER
    // =========================================================================
    /**
     * Cheap tenant filter pass — no heavy eager loads.
     * Returns ['distance' => float|null] on match, false otherwise.
     *
     * $tenantSearchHits is a precomputed array of tenant DB names that matched
     * the search term (from batchTenantSearch). Passed in to avoid per-center
     * tenant queries.
     *
     * $serviceNameHits: null = no service_name filter;
     * array of DB names that have a matching service.
     */
    private function centerMatchesFilters(
        Center $center,
        ?string $search,
        ?int $categoryId,
        ?float $userLat,
        ?float $userLng,
        ?float $radius,
        array $tenantSearchHits = [],
        ?array $serviceNameHits = null
    ) {
        // Explicit service_name filter: center must offer that service
        if ($serviceNameHits !== null && !in_array($center->database, $serviceNameHits, true)) {
            return false;
        }

        $matchedByName = $search
            ? str_contains(mb_strtolower($center->name ?? ''), $search)
            : true;

        $matchedByTenantSearch = $search
            ? in_array($center->database, $tenantSearchHits, true)
            : false;

        $needsGeo = $userLat !== null && $userLng !== null;

        // Fast exit: search-only request, no name match, no tenant match
        if (!$categoryId && !$needsGeo && $search && !$matchedByName && !$matchedByTenantSearch) {
            return false;
        }

        $distance = null;

        // Only connect to tenant when there's an actual reason to
        if ($categoryId || $needsGeo) {
            $this->connectTenant($center->database);

            if ($categoryId && !$this->tenantHasCategory($categoryId)) {
                return false;
            }

            if ($needsGeo) {
                $distance = $this->tenantMinDistance($userLat, $userLng);
                if ($distance !== null && $radius !== null && $distance > $radius) {
                    return false;
                }
            }
        }

        return ['distance' => $distance];
    }

    // =========================================================================
    // ALL CENTERS SERVICES (flat public list)
    // =========================================================================
    public function getAllCentersServices($request)
    {
        $search = $request->filled('search') ? mb_strtolower(trim($request->search)) : null;
        $isTop = $request->has('is_top')
            ? filter_var($request->input('is_top'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : null;
        $centerId = $request->filled('center_id') ? (int) $request->center_id : null;

        $centers = Center::where('status', 'approve')
            ->where(function ($q) {
                $q->whereNull('expire_date')->orWhere('expire_date', '>', now());
            })
            ->when($centerId, fn ($q) => $q->where('id', $centerId))
            ->whereNotNull('database')
            ->get(['id', 'name', 'domain', 'database']);

        $allServices = [];
        $originalDb = Config::get('database.connections.mysql.database');

        foreach ($centers as $center) {
                try {
                $safeDb = str_replace('`', '``', $center->database);
                DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
                    Config::set('database.connections.mysql.database', $center->database);

                $query = Service::with(['translations', 'media'])
                    ->when($isTop !== null, fn ($q) => $q->where('is_top', $isTop))
                    ->when($search, function ($q) use ($search) {
                        $q->whereHas('translations', function ($tq) use ($search) {
                            $tq->whereRaw('LOWER(name) LIKE ?', ['%' . $search . '%']);
                        });
                    })
                    ->orderBy('sort_order')
                    ->orderBy('id');

                foreach ($query->get() as $service) {
                    $allServices[] = [
                        'id' => $service->id,
                        'name' => $service->name,
                        'description' => $service->description,
                        'price' => $service->price,
                        'rooms_no' => $service->rooms_no,
                        'max_time' => $service->max_time,
                        'extra_time' => $service->extra_time,
                        'is_top' => (bool) $service->is_top,
                        'category_id' => $service->category_id,
                        'image' => $service->getFirstMediaUrl('Service') ?: asset('assets/img/avatars/1.png'),
                        'center_id' => $center->id,
                        'center_name' => $center->name,
                        'center_domain' => $center->domain,
                    ];
                }
            } catch (\Exception $e) {
                Log::warning('All centers services hydrate failed', [
                    'center_id' => $center->id,
                    'database' => $center->database,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->restoreMainDatabase($originalDb);

        // Optional name sort across centers
        if ($request->input('sort') === 'name') {
            usort($allServices, fn ($a, $b) => strcasecmp($a['name'] ?? '', $b['name'] ?? ''));
        }

        $perPage = (int) $request->input('per_page', 30);
        $page = (int) $request->input('page', 1);
        $total = count($allServices);
        $items = array_slice($allServices, ($page - 1) * $perPage, $perPage);

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    // =========================================================================
    // TENANT CONNECTION
    // =========================================================================
    private function connectTenant(string $database): void
    {
        $safeDb = str_replace('`', '``', $database);

        Config::set('database.connections.tenant.database', $database);

        try {
            // Reuse existing PDO connection and just switch DB
            DB::connection('tenant')->getPdo()->exec("USE `{$safeDb}`");
        } catch (\Exception $e) {
            // Connection was never established — build it fresh
            DB::purge('tenant');
            DB::reconnect('tenant');
            DB::connection('tenant')->getPdo()->exec("USE `{$safeDb}`");
        }
    }

    private function restoreMainDatabase(string $originalDb): void
    {
        $safeDb = str_replace('`', '``', $originalDb);
        try {
            DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
        } catch (\Exception $e) {
                    DB::purge('mysql');
                    DB::reconnect('mysql');
        }
        Config::set('database.connections.mysql.database', $originalDb);
    }

    /**
     * Favorite center IDs for the authenticated AppUser (optional Bearer token).
     *
     * @param  array<int>  $centerIds
     * @return array<int>
     */
    private function favoriteCenterIdsForRequest($request, array $centerIds): array
    {
        $centerIds = array_values(array_filter(array_map('intval', $centerIds)));
        if ($centerIds === []) {
            return [];
        }

        $user = $request->user();
        if (!$user instanceof AppUser) {
            return [];
        }

        return FavoriteCenter::where('user_id', $user->id)
            ->whereIn('center_id', $centerIds)
            ->pluck('center_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<int>  $centerIds
     * @return array<int, array{avg_rating: ?float, reviews_count: int}>
     */
    private function reviewStatsForCenters(array $centerIds): array
    {
        $centerIds = array_values(array_filter(array_map('intval', $centerIds)));
        if ($centerIds === []) {
            return [];
        }

        $rows = CenterReview::whereIn('center_id', $centerIds)
            ->selectRaw('center_id, COUNT(*) as reviews_count, AVG(rating) as avg_rating')
            ->groupBy('center_id')
            ->get();

        $stats = [];
        foreach ($rows as $row) {
            $stats[(int) $row->center_id] = [
                'avg_rating' => round((float) $row->avg_rating, 1),
                'reviews_count' => (int) $row->reviews_count,
            ];
        }

        return $stats;
    }

    /**
     * @param  array<int>  $centerIds
     * @return array<int, array{id:int,rating:int,comment:?string}>
     */
    private function myReviewsForRequest($request, array $centerIds): array
    {
        $centerIds = array_values(array_filter(array_map('intval', $centerIds)));
        if ($centerIds === []) {
            return [];
        }

        $user = $request->user();
        if (!$user instanceof AppUser) {
            return [];
        }

        return CenterReview::where('user_id', $user->id)
            ->whereIn('center_id', $centerIds)
            ->get(['id', 'center_id', 'rating', 'comment'])
            ->keyBy(fn ($r) => (int) $r->center_id)
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'rating' => (int) $r->rating,
                'comment' => $r->comment,
            ])
            ->all();
    }

    private function attachReviewFields(array &$centerData, int $centerId, array $reviewStats, array $myReviews): void
    {
        $stats = $reviewStats[$centerId] ?? null;
        $centerData['avg_rating'] = $stats['avg_rating'] ?? null;
        $centerData['reviews_count'] = $stats['reviews_count'] ?? 0;
        $centerData['has_review'] = isset($myReviews[$centerId]);
        $centerData['my_review'] = $myReviews[$centerId] ?? null;
    }

    /**
     * Filter by isFavorite / is_favorite query param.
     * true  → only favorited centers (requires AppUser token)
     * false → only non-favorited centers
     */
    private function applyIsFavoriteFilter($centersQuery, $request): void
    {
        $raw = $request->input('isFavorite', $request->input('is_favorite'));
        if ($raw === null || $raw === '') {
            return;
        }

        $wantFavorite = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($wantFavorite === null) {
            // Accept "1"/"0" already handled by FILTER_VALIDATE_BOOLEAN; reject invalid
            return;
        }

        $user = $request->user();
        if (!$user instanceof AppUser) {
            if ($wantFavorite) {
                $centersQuery->whereRaw('1 = 0');
            }
            return;
        }

        $favIds = FavoriteCenter::where('user_id', $user->id)->pluck('center_id');

        if ($wantFavorite) {
            $centersQuery->whereIn('id', $favIds);
        } else {
            $centersQuery->whereNotIn('id', $favIds);
        }
    }

    // =========================================================================
    // TENANT QUERIES
    // =========================================================================
    private function tenantHasCategory(int $categoryId): bool
    {
        return DB::connection('tenant')
            ->table('categories_services')
            ->where('id', $categoryId)
            ->whereNull('deleted_at')
            ->exists();
    }

    private function tenantMinDistance(float $userLat, float $userLng): ?float
    {
        $branches = DB::connection('tenant')
            ->table('branches')
            ->whereNull('deleted_at')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['latitude', 'longitude']);

        if ($branches->isEmpty()) {
            return null;
        }

        $min = null;
        foreach ($branches as $branch) {
            $dist = $this->haversineDistance(
                $userLat,
                $userLng,
                (float) $branch->latitude,
                (float) $branch->longitude
            );
            if ($min === null || $dist < $min) {
                $min = $dist;
            }
        }

        return $min;
    }

    /**
     * Search tenant DBs for category/service name matches.
     * Returns an array of database names that matched.
     */
    private function batchTenantSearch($centers, string $search): array
    {
        $dbNames = collect($centers)
            ->pluck('database')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($dbNames)) {
            return [];
        }

        $like = '%' . $search . '%';
        $hits = [];
        $originalDb = Config::get('database.connections.mysql.database');

        foreach ($dbNames as $dbName) {
            try {
                $safeDb = str_replace('`', '``', $dbName);
                DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
                Config::set('database.connections.mysql.database', $dbName);

                $matched = DB::table('service_translations as st')
                    ->join('services as s', function ($join) {
                        $join->on('s.id', '=', 'st.service_id')
                            ->whereNull('s.deleted_at');
                    })
                    ->whereRaw('LOWER(st.name) LIKE ?', [$like])
                    ->exists();

                if (!$matched) {
                    $matched = DB::table('category_service_translations')
                        ->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->exists();
                }

                if ($matched) {
                    $hits[] = $dbName;
                }
            } catch (\Throwable $e) {
                // Skip half-setup / missing-table tenants
            }
        }

        $this->restoreMainDatabase($originalDb);

        return array_values(array_unique($hits));
    }

    /**
     * Find tenant DBs that have an active service matching the given name.
     *
     * @return array<int, string> database names
     */
    private function batchTenantServiceSearch($centers, string $serviceName): array
    {
        $dbNames = collect($centers)
            ->pluck('database')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($dbNames)) {
            return [];
        }

        $like = '%' . $serviceName . '%';
        $hits = [];
        $originalDb = Config::get('database.connections.mysql.database');

        foreach ($dbNames as $dbName) {
            try {
                $safeDb = str_replace('`', '``', $dbName);
                DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
                Config::set('database.connections.mysql.database', $dbName);

                $matched = DB::table('service_translations as st')
                    ->join('services as s', function ($join) {
                        $join->on('s.id', '=', 'st.service_id')
                            ->whereNull('s.deleted_at');
                    })
                    ->whereRaw('LOWER(st.name) LIKE ?', [$like])
                    ->exists();

                if ($matched) {
                    $hits[] = $dbName;
                }
            } catch (\Throwable $e) {
                // Skip broken / incomplete tenant DBs
            }
        }

        $this->restoreMainDatabase($originalDb);

        return array_values(array_unique($hits));
    }

    private function parseServiceNameFilter($request): ?string
    {
        if ($request->filled('service_name')) {
            return mb_strtolower(trim($request->service_name));
        }
        if ($request->filled('service')) {
            return mb_strtolower(trim($request->service));
        }
        return null;
    }

    // =========================================================================
    // HYDRATION
    // =========================================================================
    /**
     * Load only the relations requested via ?include=...
     * Always keeps global_categories off the tenant (it comes from the main DB
     * and is loaded on the Center query itself).
     */
    private function hydrateCenterForList(
        Center $center,
        $userId = null,
        array $includes = ['global_categories']
    ): void {
        // Switch MySQL connection to the tenant DB without purge/reconnect.
        $safeDb = str_replace('`', '``', $center->database);
        DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
        Config::set('database.connections.mysql.database', $center->database);

        $withWorkers  = in_array('workers',   $includes, true);
        $withVacation = in_array('vacations', $includes, true);

        if (in_array('categories', $includes, true)) {
            $cats = ['translations', 'services.translations'];
            if ($withWorkers) {
                $cats[] = $withVacation ? 'services.workers.vacations' : 'services.workers';
            }
            $center->categories = CategoryService::with($cats)->get();
        }

        if (in_array('services', $includes, true)) {
            $svc = ['translations'];
            if ($withWorkers) {
                $svc[] = $withVacation ? 'workers.vacations' : 'workers';
            }
            $center->services = Service::with($svc)->where('is_top', true)->get();
        }

        if (in_array('packages', $includes, true)) {
            $center->packages = Package::with('translations')->get();
        }

        if (in_array('branches', $includes, true)) {
            $center->branches = Branch::with('translations')->get();
        }

        if (in_array('about_us', $includes, true)) {
            $center->about_us = (new PageService())->aboutUs();
        }

        if ($userId && in_array('user_packages', $includes, true)) {
            $center->user_packages = \App\Models\UserPackage::where('user_id', $userId)
                ->with(['package.translations'])
                ->get();
        }

        if ($userId && in_array('user_used_packages', $includes, true)) {
            $center->user_used_packages = \App\Models\UserUsedPackage::where('user_id', $userId)
                ->with(['service.translations'])
                ->get();
        }

        if (in_array('infos', $includes, true)) {
        $center->setRelation('infos', Info::all());
        }


        // Reviews live on central DB — safe while mysql is on tenant
        if (in_array('reviews', $includes, true)) {
            $center->setRelation(
                'reviews',
                CenterReview::with('user')
                    ->where('center_id', $center->id)
                    ->latest()
                    ->get()
            );
        }
    }

    // =========================================================================
    // CRUD
    // =========================================================================
    public function add($request)
    {
        try {
            $request['database']    = $request['domain'];
            $request['expire_date'] = now()->addDays(15);
            $request['business_type'] = $this->normalizeBusinessType($request['business_type'] ?? null, true);
            $center = Center::create($request);

            if (isset($request['image'])) {
                $center->addMedia($request['image'])->toMediaCollection('Center');
            }

            if (isset($request['primary_image'])) {
                $images = is_array($request['primary_image'])
                    ? $request['primary_image']
                    : [$request['primary_image']];
                foreach ($images as $img) {
                    $center->addMedia($img)->toMediaCollection('PrimaryImage');
                }
            }

            $center->assignRole($request['role']);
            
            if ($center->status == 'approve') {
                $this->setupCenterDatabase($center);

                $center->refresh();

                if ($center->is_setup) {
                    $this->notifyNewCenterWelcome($center);
                }
            }

            return $center;
        } catch (\Throwable $e) { 
            // 🚨 CRITICAL: If DB creation or migration fails, remove the center record
            if (isset($center) && $center->exists) {
                $center->forceDelete();
            }
            
            \Log::error('Center creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    public function setupCenterDatabase(Center $center)
    {
        if ($center->is_setup) {
            return;
        }

        $dbName     = $center->database;
        $originalDb = Config::get('database.connections.mysql.database');

        \Log::info('Attempting to create database', [
            'dbName'     => $dbName,
            'dbHost'     => env('DB_HOST', '127.0.0.1'),
            'dbUsername' => env('DB_USERNAME', 'luzori'),
        ]);

        try {
            $new_db = DB::statement(
                "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
            if (!$new_db) {
                throw new \Exception("CREATE DATABASE statement returned false.");
            }
        } catch (\Exception $dbError) {
            \Log::error('Database creation error', [
                'dbName' => $dbName,
                'error'  => $dbError->getMessage(),
            ]);
            throw new \Exception("Database creation failed: " . $dbError->getMessage());
        }

        try {
            Config::set('database.connections.tenant.database', $dbName);
            Config::set('database.connections.tenant.host', env('DB_HOST', '127.0.0.1'));
            Config::set('database.connections.tenant.port', env('DB_PORT', '3306'));
            Config::set('database.connections.tenant.username', env('DB_USERNAME', 'luzori'));
            Config::set('database.connections.tenant.password', env('DB_PASSWORD', 'LuzoriStrongPass'));
            Config::set('database.connections.mysql.database', $dbName);

            DB::purge('tenant');
            DB::purge('mysql');
            DB::reconnect('tenant');
            DB::reconnect('mysql');

            $this->resetPermissionCache();

            // 1. Run Migrations
            $migrateExit = Artisan::call('migrate', [
                '--path'     => 'database/migrations/centers',
                '--database' => 'tenant',
                '--force'    => true,
            ]);
            
            $migrateOutput = Artisan::output();
            \Log::info('Migration output: ' . $migrateOutput);

            // 🚨 Check if migration command failed
            if ($migrateExit !== 0) {
                throw new \Exception("Migration failed with exit code {$migrateExit}: " . $migrateOutput);
            }

            // 🚨 Check if the tables actually exist after running migrations
            if (!\Illuminate\Support\Facades\Schema::connection('tenant')->hasTable('center_users')) {
                throw new \Exception("Migrations ran but no tables were found in the tenant database.");
            }
            
            $this->resetPermissionCache();

            // 2. Run Seeders
            $seeders = [
                'WeekDaySeeder',
                'CenterUserPermissionSeeder',
                'CenterUserRoleSeeder',
                'LanguageSeeder',
                'InfoSeeder',
                'PageSeeder',
                'SettingSeeder',
                'PaymentMethodSeeder',
                'WorkerSeeder',
                'BranchSeeder',
            ];

            foreach ($seeders as $seeder) {
                $seedExit = Artisan::call('db:seed', [
                    '--class'    => $seeder,
                    '--database' => 'tenant',
                    '--force'    => true,
                ]);
                
                $seedOutput = Artisan::output();
                
                // 🚨 Check if the seeder failed
                if ($seedExit !== 0) {
                    throw new \Exception("Seeder {$seeder} failed with exit code {$seedExit}: " . $seedOutput);
                }
            }

            $this->seedDefaultBranchTranslations($center);

            $userData = $center->only(['name', 'email', 'country_code', 'phone', 'currency']);
            $userData['created_at'] = now();
            $userData['updated_at'] = now();
            $userData['password']   = $center->password;

            // 3. Insert the default admin user
            $centerUserId = DB::connection('tenant')
                ->table('center_users')
                ->insertGetId($userData);

            // 🚨 Check if the insert actually happened
            if (!$centerUserId || !is_numeric($centerUserId)) {
                throw new \Exception("Failed to insert the admin user into center_users table.");
            }

            DB::connection('tenant')->table('model_has_roles')->insert([
                'role_id'    => 1,
                'model_type' => 'App\Models\CenterUser',
                'model_id'   => $centerUserId,
            ]);
            
            $center->update(['is_setup' => true]);
            \Log::info("Center setup completed successfully: " . $dbName);
            
        } catch (\Throwable $e) { 
            \Log::error("Center setup failed for {$dbName}: " . $e->getMessage());
            
            // Restore central DB connection BEFORE dropping the failed database
            Config::set('database.connections.mysql.database', $originalDb);
            DB::purge('mysql');
            DB::reconnect('mysql');
            
            // 🚨 DROP THE FAILED/EMPTY DATABASE SO IT DOESN'T LEAVE JUNK
            try {
                DB::statement("DROP DATABASE IF EXISTS `$dbName`");
                \Log::info("Dropped empty/failed database: {$dbName}");
            } catch (\Exception $dropEx) {
                \Log::error("Failed to drop DB {$dbName}: " . $dropEx->getMessage());
            }
            
            throw new \Exception("Center DB setup failed: " . $e->getMessage());
            
        } finally {
            // Always restore the main database connection
            Config::set('database.connections.mysql.database', $originalDb);
            DB::purge('mysql');
            DB::reconnect('mysql');
            $this->resetPermissionCache();
        }
    }

    private function resetPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function edit($request)
    {
        DB::beginTransaction();
        try {
            $center = Center::withTrashed()->find($request['id']);
    
            $oldSnapshot = [
                'name'         => (string) ($center->name ?? ''),
                'email'        => (string) ($center->email ?? ''),
                'phone'        => (string) ($center->phone ?? ''),
                'country_code' => (string) ($center->country_code ?? ''),
                'currency'     => (string) ($center->currency ?? ''),
                'bank_name'    => (string) ($center->bank_name ?? ''),
                'status'       => (string) ($center->status ?? ''),
                'is_setup'     => (bool) $center->is_setup,
            ];
    
            if (isset($request['image'])) {
                $center->clearMediaCollection('Center');
                $center->addMedia($request['image'])->toMediaCollection('Center');
            }
    
            if (!empty($request['delete_primary_images'])) {
                $mediaIds = array_filter(explode(',', $request['delete_primary_images']));
                foreach ($mediaIds as $mediaId) {
                    $media = $center->media()->where('id', $mediaId)->first();
                    if ($media) {
                        $media->delete();
                    }
                }
            }

            if (isset($request['primary_image'])) {
                $images = is_array($request['primary_image'])
                    ? $request['primary_image']
                    : [$request['primary_image']];
                foreach ($images as $img) {
                    $center->addMedia($img)->toMediaCollection('PrimaryImage');
                }
            }

            if (isset($request['password']) && empty($request['password'])) {
                unset($request['password']);
            }

            $oldEmail = $center->email;
            $this->guardBusinessTypeChange($center, $request['business_type'] ?? $center->business_type);
            if (array_key_exists('business_type', $request)) {
                $request['business_type'] = $this->normalizeBusinessType($request['business_type'], false, $center->business_type);
            }
            $center->update($request);
            
            if (isset($request['role'])) {
                $center->roles()->detach();
                $center->assignRole($request['role']);
            }

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            \Log::error('Center update failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        // 🚨 IMPORTANT: Move Setup DB and Sync outside the transaction
        try {
            if ($center->status == 'approve' && !$center->is_setup) {
                $this->setupCenterDatabase($center);
            }
            $this->syncTenantCenterUser($center, $oldEmail, $request);
        } catch (Exception $e) {
            \Log::error('Center DB setup failed after update', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    
        $this->notifyCenterEdited($center->fresh(), $oldSnapshot);
    
        return $center;
    }

 

   


   

    private function normalizeBusinessType(?string $type, bool $creating, ?string $currentType = null): string
    {
        $type = $type ?: config('business_profiles.default', 'salon');
        $known = config('business_profiles.types', ['salon']);

        if (!in_array($type, $known, true)) {
            throw new Exception(__('field.unsupported_business_type'));
        }

        $selectable = config('business_profiles.selectable', ['salon']);
        if ($creating && !in_array($type, $selectable, true)) {
            throw new Exception(__('field.unsupported_business_type'));
        }

        if (!$creating && $type !== $currentType && !in_array($type, $selectable, true)) {
            throw new Exception(__('field.unsupported_business_type'));
        }

        return $type;
    }

    private function guardBusinessTypeChange(Center $center, ?string $newType): void
    {
        $newType = $newType ?: ($center->business_type ?: 'salon');
        $current = $center->business_type ?: 'salon';

        if ($newType === $current) {
            return;
        }

        if ($this->centerHasOperationalTransactions($center)) {
            throw new Exception(__('field.business_type_locked'));
        }
    }

    private function centerHasOperationalTransactions(Center $center): bool
    {
        if (!$center->is_setup || empty($center->database)) {
            return false;
        }

        $originalDb = Config::get('database.connections.mysql.database');

        try {
            Config::set('database.connections.mysql.database', $center->database);
            DB::purge('mysql');
            DB::reconnect('mysql');

            foreach (['sales', 'bookings', 'buy_products'] as $table) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)
                    && DB::table($table)->exists()) {
                    return true;
                }
            }

            return false;
        } finally {
            Config::set('database.connections.mysql.database', $originalDb);
            DB::purge('mysql');
            DB::reconnect('mysql');
        }
    }

    private function seedDefaultBranchTranslations(Center $center): void
    {
        $branchId = DB::connection('tenant')
            ->table('branches')
            ->orderBy('id')
            ->value('id');

        if (!$branchId) {
            return;
        }

        $centerName = $center->name;
        $now = now();

        foreach (['en', 'ar'] as $locale) {
            DB::connection('tenant')->table('branch_translations')->insert([
                'branch_id'  => $branchId,
                'name'       => $centerName,
                'city'       => $centerName,
                'address'    => $centerName,
                'locale'     => $locale,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }


   

    /**
     * Mirror center profile onto the tenant center_users row that shares the previous email.
     */
    private function syncTenantCenterUser(Center $center, ?string $oldEmail, array $request): void
    {
        if (!$oldEmail || !$center->database) {
            return;
        }

        $payload = [];
        foreach (['name', 'email', 'country_code', 'phone', 'currency', 'bank_name'] as $field) {
            if (array_key_exists($field, $request)) {
                $payload[$field] = $center->{$field};
            }
        }

        // Center mutator already hashed the password; write it directly so it is not hashed again.
        if (!empty($request['password'])) {
            $payload['password'] = $center->password;
        }

        if ($payload === []) {
            return;
        }

        $payload['updated_at'] = now();

        Config::set('database.connections.tenant.database', $center->database);
        DB::purge('tenant');
        DB::reconnect('tenant');

        DB::connection('tenant')
            ->table('center_users')
            ->where('email', $oldEmail)
            ->update($payload);
    }

    public function delete($id)
    {
        $center = Center::withTrashed()->find($id);
        $center->tokens()->delete();
        $center->fcmTokens()->delete();
        $center->delete();
        return $center;
    }

        /**
     * Paginated workers for a single center.
     * Returns null if the center doesn't exist, or a LengthAwarePaginator.
     */
    public function getCenterWorkers($request, int $id): ?LengthAwarePaginator
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(1, min($perPage, 100));
        $page    = max(1, (int) $request->input('page', 1));

        $center = Center::where('status', 'approve')
            ->where(function ($q) {
                $q->whereNull('expire_date')->orWhere('expire_date', '>', now());
            })
            ->find($id);

        if (!$center) {return null;}

        // No tenant DB → empty page
        if (!$center->database) {
            return new LengthAwarePaginator(
                [],
                0,
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        $originalDb = Config::get('database.connections.mysql.database');

        try {
            // Switch to tenant DB
            $safeDb = str_replace('`', '``', $center->database);
            DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
            Config::set('database.connections.mysql.database', $center->database);

            // --- optional filters ---
            $branchId  = $request->filled('branch_id')  ? (int) $request->branch_id  : null;
            $search    = $request->filled('search')
                ? '%' . mb_strtolower(trim($request->search)) . '%'
                : null;

            $paginator = \App\Models\Worker::query()
                ->with(['vacations', 'branch', 'media'])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when($search,   fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$search]))
                ->orderBy('id')
                ->paginate($perPage, ['*'], 'page', $page);

            // Map while still on tenant connection so media() resolves
            $items = collect($paginator->items())->map(function ($worker) {
                return [
                    'id'              => (int) $worker->id,
                    'name'            => $worker->name,
                    'image'           => $worker->getFirstMediaUrl('Worker')
                                            ?: asset('assets/img/avatars/1.png'),
                    'has_commission'  => (int) $worker->has_commission,
                    'email'           => $worker->email,
                    'phone'           => $worker->phone,
                    'country_code'    => $worker->country_code,
                    'is_professional' => (int) $worker->is_professional,
                    'branch_id'       => (int) $worker->branch_id,
                    'branch_name'     => optional($worker->branch)->name,
                    'vacations'       => $worker->vacations,
                ];
            })->all();

            return new LengthAwarePaginator(
                $items,
                $paginator->total(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } catch (\Exception $e) {
            Log::warning('Center workers pagination failed', [
                'center_id' => $center->id,
                'database'  => $center->database,
                'error'     => $e->getMessage(),
            ]);

            return new LengthAwarePaginator(
                [],
                0,
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } finally {
            $this->restoreMainDatabase($originalDb);
        }
    }
        /**
     * Paginated products for a single center.
     * Returns null if the center doesn't exist, or a LengthAwarePaginator.
     */
   public function getCenterProducts($request, int $id): ?LengthAwarePaginator
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(1, min($perPage, 100));
        $page    = max(1, (int) $request->input('page', 1));

        $center = Center::where('status', 'approve')
            ->where(function ($q) {
                $q->whereNull('expire_date')->orWhere('expire_date', '>', now());
            })
            ->find($id);

        if (!$center) {
            return null;
        }

        if (!$center->database) {
            return new LengthAwarePaginator(
                [], 0, $perPage, $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        $originalDb = Config::get('database.connections.mysql.database');

        try {
            $safeDb = str_replace('`', '``', $center->database);
            DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
            Config::set('database.connections.mysql.database', $center->database);

            // --- filters that match the real schema ---
            $branchId   = $request->filled('branch_id')   ? (int) $request->branch_id   : null;
            $categoryId = $request->filled('category_id') ? (int) $request->category_id : null;
            $brandId    = $request->filled('brand_id')    ? (int) $request->brand_id    : null;
            $search     = $request->filled('search')
                ? '%' . mb_strtolower(trim($request->search)) . '%'
                : null;

            $paginator = \App\Models\Product::query()
                ->with([
                    'translations',
                    'media',
                    'brand',
                    'category',
                    'skus',
                    'primarySku',
                    'branches',   // pivot: stock_quantity
                ])
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->when($brandId,    fn ($q) => $q->where('brand_id', $brandId))
                // branch filter goes through the pivot, not a column
                ->when($branchId, fn ($q) => $q->whereHas('branches', function ($bq) use ($branchId) {
                    $bq->where('branches.id', $branchId);
                }))
                // search only inside translations (name + text)
                ->when($search, function ($q) use ($search) {
                    $q->whereHas('translations', function ($tq) use ($search) {
                        $tq->whereRaw('LOWER(name) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(text) LIKE ?', [$search]);
                    });
                })
                ->orderBy('id')
                ->paginate($perPage, ['*'], 'page', $page);

            $items = collect($paginator->items())->map(function ($product) use ($branchId) {
                // if a specific branch was requested, expose its stock
                $stockQuantity = null;
                if ($branchId && $product->relationLoaded('branches')) {
                    $pivot = $product->branches->firstWhere('id', $branchId);
                    $stockQuantity = $pivot?->pivot?->stock_quantity;
                }

                return [
                    'id'               => (int) $product->id,
                    'name'             => $product->name,          // auto from translation
                    'text'             => $product->text,
                    'short_description'=> $product->short_description,
                    'barcode'          => $product->barcode,
                    'brand_id'         => $product->brand_id !== null ? (int) $product->brand_id : null,
                    'brand_name'       => optional($product->brand)->name,
                    'category_id'      => $product->category_id !== null ? (int) $product->category_id : null,
                    'category_name'    => optional($product->category)->name,
                    'measure_unit'     => $product->measure_unit,
                    'measure_amount'   => $product->measure_amount,
                    'supply_price'     => $product->supply_price,
                    'retail_price'     => $product->retail_price,
                    'markup'           => $product->markup,
                    'allow_retail_sales' => (bool) $product->allow_retail_sales,
                    'track_stock'      => (bool) $product->track_stock,
                    'image'            => $product->getFirstMediaUrl('Product')
                                            ?: asset('assets/img/avatars/1.png'),
                    'stock_quantity'   => $stockQuantity,
                    'skus'             => $product->relationLoaded('skus')
                        ? $product->skus->map(fn ($s) => [
                            'id'    => (int) $s->id,
                            'name'  => $s->name  ?? null,
                            'price' => $s->price ?? null,
                            'type'  => $s->type  ?? null,
                        ])->values()->all()
                        : [],
                    'translations' => $product->relationLoaded('translations')
                        ? $product->translations->map(fn ($t) => [
                            'locale' => $t->locale,
                            'name'   => $t->name,
                            'text'   => $t->text,
                        ])->values()->all()
                        : [],
                ];
            })->all();

            return new LengthAwarePaginator(
                $items,
                $paginator->total(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } catch (\Exception $e) {
            Log::warning('Center products pagination failed', [
                'center_id' => $center->id,
                'database'  => $center->database,
                'error'     => $e->getMessage(),
                'sql'       => $e instanceof \Illuminate\Database\QueryException ? $e->getSql() : null,
            ]);

            return new LengthAwarePaginator(
                [], 0, $perPage, $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } finally {
            $this->restoreMainDatabase($originalDb);
        }
    }
        /**
     * Single product for a specific center.
     * Returns null if the center or product doesn't exist.
     */
    public function getCenterProductById($request, int $centerId, int $productId): ?array
    {
        $center = Center::where('status', 'approve')
            ->where(function ($q) {
                $q->whereNull('expire_date')->orWhere('expire_date', '>', now());
            })
            ->find($centerId);

        if (!$center || !$center->database) {
            return null;
        }

        $originalDb = Config::get('database.connections.mysql.database');

        try {
            // Switch to tenant DB
            $safeDb = str_replace('`', '``', $center->database);
            DB::connection('mysql')->getPdo()->exec("USE `{$safeDb}`");
            Config::set('database.connections.mysql.database', $center->database);

            $product = \App\Models\Product::query()
                ->with([
                    'translations',
                    'media',
                    'brand',
                    'category',
                    'skus',
                    'primarySku',
                    'branches',   // pivot: stock_quantity
                    'mainStocks',
                ])
                ->find($productId);

            if (!$product) {
                return null;
            }

            // Map while still on tenant connection so media()/relations resolve
            return [
                'id'                 => (int) $product->id,
                'center_id'          => (int) $center->id,
                'center_name'        => $center->name,
                'center_domain'      => $center->domain,

                'name'               => $product->name,   // from translation
                'text'               => $product->text,
                'short_description'  => $product->short_description,
                'barcode'            => $product->barcode,

                'brand_id'           => $product->brand_id !== null ? (int) $product->brand_id : null,
                'brand_name'         => optional($product->brand)->name,
                'category_id'        => $product->category_id !== null ? (int) $product->category_id : null,
                'category_name'      => optional($product->category)->name,

                'measure_unit'       => $product->measure_unit,
                'measure_amount'     => $product->measure_amount,
                'supply_price'       => $product->supply_price,
                'retail_price'       => $product->retail_price,
                'markup'             => $product->markup,
                'allow_retail_sales' => (bool) $product->allow_retail_sales,
                'track_stock'        => (bool) $product->track_stock,

                'image'              => $product->getFirstMediaUrl('Product')
                                            ?: asset('assets/img/avatars/1.png'),
                'gallery'            => $product->relationLoaded('media')
                    ? $product->getMedia('Product')->map(fn ($m) => $m->getUrl())->values()->all()
                    : [],

                'skus' => $product->relationLoaded('skus')
                    ? $product->skus->map(fn ($s) => [
                        'id'    => (int) $s->id,
                        'name'  => $s->name  ?? null,
                        'price' => $s->price ?? null,
                        'type'  => $s->type  ?? null,
                        'order' => $s->order ?? null,
                    ])->values()->all()
                    : [],

                'primary_sku' => $product->primarySku ? [
                    'id'    => (int) $product->primarySku->id,
                    'name'  => $product->primarySku->name  ?? null,
                    'price' => $product->primarySku->price ?? null,
                ] : null,

                'branches' => $product->relationLoaded('branches')
                    ? $product->branches->map(fn ($b) => [
                        'id'             => (int) $b->id,
                        'name'           => $b->name,
                        'stock_quantity' => $b->pivot->stock_quantity ?? null,
                    ])->values()->all()
                    : [],

                'translations' => $product->relationLoaded('translations')
                    ? $product->translations->map(fn ($t) => [
                        'locale' => $t->locale,
                        'name'   => $t->name,
                        'text'   => $t->text,
                    ])->values()->all()
                    : [],
            ];
        } catch (\Exception $e) {
            Log::warning('Center product show failed', [
                'center_id'  => $center->id,
                'product_id' => $productId,
                'database'   => $center->database,
                'error'      => $e->getMessage(),
            ]);

            return null;
        } finally {
            $this->restoreMainDatabase($originalDb);
        }
    }
  
    private function notifyNewCenterWelcome(Center $center): void
    {
        try {
            $name = trim((string) ($center->name ?? 'Center'));
            if ($name === '') {
                $name = 'Center';
            }

            app(AppNotificationService::class)->notifyCenterEvent(
                $center,
                'system',
                [
                    'en' => [
                        'title' => 'Welcome!',
                        'text'  => 'Welcome to your center "' . $name . '". '
                                . 'Your account has been set up and is ready to use.',
                    ],
                    'ar' => [
                        'title' => 'مرحباً بك!',
                        'text'  => 'مرحباً بك في مركزك "' . $name . '". '
                                . 'تم إعداد حسابك وهو جاهز للاستخدام.',
                    ],
                ],
                [
                    'action'    => 'center_created',
                    'center_id' => (string) $center->id,
                    'domain'    => (string) ($center->domain ?? ''),
                ]
            );
        } catch (\Throwable $e) {
            // The notification must never break center creation.
            Log::warning('notifyNewCenterWelcome failed', [
                'center_id' => $center->id ?? null,
                'error'     => $e->getMessage(),
            ]);
        }
    }

    
    private function notifyCenterEdited(Center $center, array $old): void
    {
        try {
            // Fields whose change is worth a notification.
            $infoFields = ['name', 'email', 'phone', 'country_code', 'currency', 'bank_name'];

            $infoChanges = [];
            foreach ($infoFields as $field) {
                $oldVal = (string) ($old[$field] ?? '');
                $newVal = (string) ($center->{$field} ?? '');
                if ($oldVal !== $newVal) {
                    $infoChanges[$field] = ['old' => $oldVal, 'new' => $newVal];
                }
            }

            $oldStatus  = (string) ($old['status'] ?? '');
            $newStatus  = (string) ($center->status ?? '');
            $wasSetup   = (bool) ($old['is_setup'] ?? false);
            $isSetup    = (bool) $center->is_setup;
            $statusJustApproved = ($newStatus === 'approve' && $oldStatus !== 'approve' && $isSetup);
            $statusLeftApprove  = ($oldStatus === 'approve' && $newStatus !== 'approve');

            if (empty($infoChanges) && !$statusJustApproved && !$statusLeftApprove) {
                return; // nothing meaningful changed — don't spam
            }

            $name = trim((string) ($center->name ?? 'Center')) ?: 'Center';

            // ---------- Build message parts ----------
            $enParts = [];
            $arParts = [];
            $action  = 'center_edited';
            $titleEn = 'Center Information Updated';
            $titleAr = 'تم تحديث معلومات المركز';

            if ($statusJustApproved) {
                $action  = 'center_approved';
                $titleEn = 'Your Center is Approved';
                $titleAr = 'تمت الموافقة على مركزك';

                $enParts[] = 'Welcome to your center "' . $name . '". Your account has been approved and is now active.';
                $arParts[] = 'مرحباً بك في مركزك "' . $name . '". تمت الموافقة على حسابك وأصبح نشطاً.';
            } elseif ($statusLeftApprove) {
                $action  = 'center_status_changed';
                $titleEn = 'Center Status Changed';
                $titleAr = 'تم تغيير حالة المركز';

                $enParts[] = 'Your center status has been changed from "' . $oldStatus . '" to "' . $newStatus . '".';
                $arParts[] = 'تم تغيير حالة مركزك من "' . $oldStatus . '" إلى "' . $newStatus . '".';
            }

            // Info field changes (independent of status)
            $fieldLabels = [
                'name'         => ['en' => 'name',      'ar' => 'الاسم'],
                'email'        => ['en' => 'email',     'ar' => 'البريد الإلكتروني'],
                'phone'        => ['en' => 'phone',     'ar' => 'الهاتف'],
                'country_code' => ['en' => 'country',   'ar' => 'الدولة'],
                'currency'     => ['en' => 'currency',  'ar' => 'العملة'],
                'bank_name'    => ['en' => 'bank name', 'ar' => 'اسم البنك'],
            ];

            foreach ($infoChanges as $field => $vals) {
                $enLabel = $fieldLabels[$field]['en'];
                $arLabel = $fieldLabels[$field]['ar'];

                // Hide the actual values for phone/email from push — show only the field name.
                $enParts[] = ucfirst($enLabel) . ' has been updated.';
                $arParts[] = 'تم تحديث ' . $arLabel . '.';
            }

            if (empty($enParts)) {
                return;
            }

            // ---------- Send ----------
            app(AppNotificationService::class)->notifyCenterEvent(
                $center,
                'system',
                [
                    'en' => ['title' => $titleEn, 'text' => implode(' ', $enParts)],
                    'ar' => ['title' => $titleAr, 'text' => implode(' ', $arParts)],
                ],
                [
                    'action'         => $action,
                    'center_id'      => (string) $center->id,
                    'old_status'     => $oldStatus,
                    'new_status'     => $newStatus,
                    'changed_fields' => implode(',', array_keys($infoChanges)),
                ]
            );
        } catch (\Throwable $e) {
            // Never break the edit response because of a notification issue.
            Log::warning('notifyCenterEdited failed', [
                'center_id' => $center->id ?? null,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}