<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublisherRequest;
use App\Models\Publisher;
use App\Support\ApiResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Publishers', description: 'Publisher management (CRUD)')]
class PublisherController extends Controller
{
    use ApiResponse, ListQuery;

    #[OA\Get(
        path: '/api/publishers',
        tags: ['Publishers'],
        summary: 'List publishers',
        description: 'Paginated list with search (q), sorting (sort_by, sort_dir) and pagination (page, per_page).',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Search by publisher name', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort_by', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['name', 'established_year', 'created_at'], default: 'name')),
            new OA\Parameter(name: 'sort_dir', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated list of publishers'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        [$q, $sortBy, $sortDir, $perPage] = $this->listParams($request, ['name', 'established_year', 'created_at']);

        $publishers = Publisher::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->withCount('books')
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        return $this->success('Publishers retrieved.', $publishers->items(), $this->pageMeta($publishers, $q, $sortBy, $sortDir));
    }

    #[OA\Get(
        path: '/api/publishers/{publisher}',
        tags: ['Publishers'],
        summary: 'Show a single publisher',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'publisher', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'The publisher'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
        ],
    )]
    public function show(Publisher $publisher): JsonResponse
    {
        $publisher->loadCount('books');

        return $this->success('Publisher retrieved.', $publisher);
    }

    #[OA\Post(
        path: '/api/publishers',
        tags: ['Publishers'],
        summary: 'Create a publisher',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, example: 'Fajar Baru Press'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Independent publisher since 1998.'),
                    new OA\Property(property: 'established_year', type: 'integer', nullable: true, example: 1998),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Publisher created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function store(PublisherRequest $request): JsonResponse
    {
        $publisher = Publisher::create($request->validated());

        return $this->success('Publisher created.', $publisher, null, 201);
    }

    #[OA\Put(
        path: '/api/publishers/{publisher}',
        tags: ['Publishers'],
        summary: 'Update a publisher',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'publisher', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                    new OA\Property(property: 'established_year', type: 'integer', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Publisher updated'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function update(PublisherRequest $request, Publisher $publisher): JsonResponse
    {
        $publisher->update($request->validated());

        return $this->success('Publisher updated.', $publisher);
    }

    #[OA\Delete(
        path: '/api/publishers/{publisher}',
        tags: ['Publishers'],
        summary: 'Delete a publisher',
        description: 'Fails with 409 while the publisher still has books.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'publisher', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Publisher deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 409, description: 'Still referenced by books'),
        ],
    )]
    public function destroy(Publisher $publisher): JsonResponse
    {
        $publisher->delete();

        return $this->success('Publisher deleted.');
    }
}
