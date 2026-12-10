<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Support\ApiResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Books', description: 'Book management (CRUD)')]
class BookController extends Controller
{
    use ApiResponse, ListQuery;

    #[OA\Get(
        path: '/api/books',
        tags: ['Books'],
        summary: 'List books',
        description: 'Paginated list with search over title (q), filters by author/publisher, sorting and pagination.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Search by title', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'author_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'publisher_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'sort_by', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['title', 'published_year', 'price', 'created_at'], default: 'title')),
            new OA\Parameter(name: 'sort_dir', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated list of books (with author and publisher)'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        [$q, $sortBy, $sortDir, $perPage] = $this->listParams($request, ['title', 'published_year', 'price', 'created_at']);

        $authorId = $request->query('author_id');
        $publisherId = $request->query('publisher_id');

        $books = Book::query()
            ->with(['author', 'publisher'])
            ->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%"))
            ->when($authorId !== null && $authorId !== '', fn ($query) => $query->where('author_id', (int) $authorId))
            ->when($publisherId !== null && $publisherId !== '', fn ($query) => $query->where('publisher_id', (int) $publisherId))
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        return $this->success('Books retrieved.', $books->items(), $this->pageMeta($books, $q, $sortBy, $sortDir));
    }

    #[OA\Get(
        path: '/api/books/{book}',
        tags: ['Books'],
        summary: 'Show a single book',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'The book (with author and publisher)'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
        ],
    )]
    public function show(Book $book): JsonResponse
    {
        $book->load(['author', 'publisher']);

        return $this->success('Book retrieved.', $book);
    }

    #[OA\Post(
        path: '/api/books',
        tags: ['Books'],
        summary: 'Create a book',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'isbn', 'author_id', 'publisher_id'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 200, example: 'Rumah Semangka'),
                    new OA\Property(property: 'isbn', type: 'string', maxLength: 20, example: '978-602-0000-00-1'),
                    new OA\Property(property: 'synopsis', type: 'string', nullable: true),
                    new OA\Property(property: 'published_year', type: 'integer', nullable: true, example: 2021),
                    new OA\Property(property: 'price', type: 'number', format: 'float', nullable: true, example: 89000),
                    new OA\Property(property: 'author_id', type: 'integer', example: 1),
                    new OA\Property(property: 'publisher_id', type: 'integer', example: 1),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Book created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function store(BookRequest $request): JsonResponse
    {
        $book = Book::create($request->validated());

        return $this->success('Book created.', $book->load(['author', 'publisher']), null, 201);
    }

    #[OA\Put(
        path: '/api/books/{book}',
        tags: ['Books'],
        summary: 'Update a book',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'isbn', 'author_id', 'publisher_id'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 200),
                    new OA\Property(property: 'isbn', type: 'string', maxLength: 20),
                    new OA\Property(property: 'synopsis', type: 'string', nullable: true),
                    new OA\Property(property: 'published_year', type: 'integer', nullable: true),
                    new OA\Property(property: 'price', type: 'number', format: 'float', nullable: true),
                    new OA\Property(property: 'author_id', type: 'integer'),
                    new OA\Property(property: 'publisher_id', type: 'integer'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Book updated'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function update(BookRequest $request, Book $book): JsonResponse
    {
        $book->update($request->validated());

        return $this->success('Book updated.', $book->load(['author', 'publisher']));
    }

    #[OA\Delete(
        path: '/api/books/{book}',
        tags: ['Books'],
        summary: 'Delete a book',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Book deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
        ],
    )]
    public function destroy(Book $book): JsonResponse
    {
        $book->delete();

        return $this->success('Book deleted.');
    }
}
