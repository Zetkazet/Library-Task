<?php

namespace App\Swagger;

use OpenApi\Attributes as OA;

/**
 * Global OpenAPI metadata. Only annotations — scanned by l5-swagger,
 * never instantiated at runtime.
 */
#[OA\Info(
    title: 'Catalog API',
    version: '1.0.0',
    description: 'REST API for a publishing company catalog: Books, Authors and Publishers. '
        .'All CRUD endpoints are protected by JWT bearer authentication.',
)]
#[OA\Server(url: '/', description: 'API root (current host)')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Paste the token returned by POST /api/auth/login or /api/auth/register.',
)]
#[OA\Tag(name: 'Authentication', description: 'Register, login, logout and current user')]
#[OA\Tag(name: 'Publishers', description: 'Publisher management (CRUD)')]
#[OA\Tag(name: 'Authors', description: 'Author management (CRUD)')]
#[OA\Tag(name: 'Books', description: 'Book management (CRUD)')]
class ApiInfo
{
}
