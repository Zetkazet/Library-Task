<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Shared query-parameter handling for list endpoints
 * (pagination, filtering, sorting) — used by all resource controllers.
 */
trait ListQuery
{
    /**
     * Parse and sanitise pagination / sorting query parameters.
     *
     * @param  array<int, string>  $sortable  Whitelisted sort columns; first one is the default.
     * @return array{0: string, 1: string, 2: string, 3: int}  [$q, $sortBy, $sortDir, $perPage]
     */
    protected function listParams(Request $request, array $sortable): array
    {
        $q = trim((string) $request->query('q', ''));

        $sortBy = (string) $request->query('sort_by', $sortable[0]);
        if (! in_array($sortBy, $sortable, true)) {
            $sortBy = $sortable[0];
        }

        $sortDir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $perPage = (int) $request->query('per_page', 10);
        $perPage = max(1, min($perPage, 100));

        return [$q, $sortBy, $sortDir, $perPage];
    }

    /**
     * Build the meta block returned alongside paginated data.
     *
     * @return array<string, mixed>
     */
    protected function pageMeta(LengthAwarePaginator $paginator, string $q, string $sortBy, string $sortDir): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'total_pages' => $paginator->lastPage(),
            'q' => $q !== '' ? $q : null,
            'sort_by' => $sortBy,
            'sort_dir' => $sortDir,
        ];
    }
}
