<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthorRequest;
use App\Models\Author;
use App\Support\ApiResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Authors', description: 'Author management (CRUD)')]
class AuthorController extends Controller
{
    use ApiResponse, ListQuery;

    #[OA\Get(
        path: '/api/authors',
        tags: ['Authors'],
        summary: 'List authors',
        description: 'Paginated list with search over name/email (q), sorting and pagination.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Search by name or email', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort_by', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['name', 'birth_date', 'created_at'], default: 'name')),
            new OA\Parameter(name: 'sort_dir', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated list of authors'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        [$q, $sortBy, $sortDir, $perPage] = $this->listParams($request, ['name', 'birth_date', 'created_at']);

        $authors = Author::query()
            ->when(
                $q !== '',
                fn ($query) => $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
                }),
            )
            ->withCount('books')
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        return $this->success('Authors retrieved.', $authors->items(), $this->pageMeta($authors, $q, $sortBy, $sortDir));
    }

    #[OA\Get(
        path: '/api/authors/{author}',
        tags: ['Authors'],
        summary: 'Show a single author',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'author', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'The author (includes books_count)'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
        ],
    )]
    public function show(Author $author): JsonResponse
    {
        $author->loadCount('books');

        return $this->success('Author retrieved.', $author);
    }

    #[OA\Post(
        path: '/api/authors',
        tags: ['Authors'],
        summary: 'Create an author',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, example: 'Andira Putri'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'andira@example.com'),
                    new OA\Property(property: 'bio', type: 'string', nullable: true),
                    new OA\Property(property: 'birth_date', type: 'string', format: 'date', nullable: true, example: '1985-04-12'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Author created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function store(AuthorRequest $request): JsonResponse
    {
        $author = Author::create($request->validated());

        return $this->success('Author created.', $author, null, 201);
    }

    #[OA\Put(
        path: '/api/authors/{author}',
        tags: ['Authors'],
        summary: 'Update an author',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'author', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150),
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                    new OA\Property(property: 'bio', type: 'string', nullable: true),
                    new OA\Property(property: 'birth_date', type: 'string', format: 'date', nullable: true),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Author updated'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function update(AuthorRequest $request, Author $author): JsonResponse
    {
        $author->update($request->validated());

        return $this->success('Author updated.', $author);
    }

    #[OA\Delete(
        path: '/api/authors/{author}',
        tags: ['Authors'],
        summary: 'Delete an author',
        description: 'Fails with 409 while the author still has books.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'author', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Author deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 409, description: 'Still referenced by books'),
        ],
    )]
    public function destroy(Author $author): JsonResponse
    {
        $author->delete();

        return $this->success('Author deleted.');
    }
}
