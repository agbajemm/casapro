<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

/**
 * Shared envelope helpers for the CasaPro API (CONVENTIONS.md). Success is
 * { data, meta? }; lists are cursor-paginated; errors use the canonical codes.
 */
abstract class ApiController extends Controller
{
    use AuthorizesRequests;

    protected function data(mixed $data, array $meta = [], int $status = 200): JsonResponse
    {
        $body = ['data' => $data];
        if (! empty($meta)) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    protected function paginated(CursorPaginator $page, callable $map, array $extraMeta = []): JsonResponse
    {
        return response()->json([
            'data' => collect($page->items())->map($map)->values(),
            'meta' => array_merge([
                'next_cursor' => $page->nextCursor()?->encode(),
                'per_page' => $page->perPage(),
            ], $extraMeta),
        ]);
    }

    protected function error(string $code, string $message, array $fields = [], int $status = 422): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if (! empty($fields)) {
            $error['fields'] = $fields;
        }

        return response()->json(['error' => $error], $status);
    }
}
