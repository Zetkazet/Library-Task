<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

#[OA\Tag(name: 'Authentication', description: 'Register, login, logout and current user')]
class AuthController extends Controller
{
    use ApiResponse;

    #[OA\Post(
        path: '/api/auth/register',
        tags: ['Authentication'],
        summary: 'Register a new user',
        description: 'Creates a new user account and returns a JWT access token.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 100, example: 'Jane Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 150, example: 'jane@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, maxLength: 72, example: 'password123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'password123'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'User created — returns user, token, token_type, expires_in'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 429, description: 'Too many requests'),
        ],
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());
        $token = JWTAuth::fromUser($user);

        return $this->success('Registration successful.', $this->tokenPayload($user, $token), null, 201);
    }

    #[OA\Post(
        path: '/api/auth/login',
        tags: ['Authentication'],
        summary: 'Login with email and password',
        description: 'Validates credentials and returns a JWT access token.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'user@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Login successful — returns user, token, token_type, expires_in'),
            new OA\Response(response: 401, description: 'Invalid credentials'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 429, description: 'Too many requests'),
        ],
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->error('Invalid email or password.', 401);
        }

        $token = JWTAuth::fromUser($user);

        return $this->success('Login successful.', $this->tokenPayload($user, $token));
    }

    #[OA\Get(
        path: '/api/auth/me',
        tags: ['Authentication'],
        summary: 'Current authenticated user',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'The authenticated user'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function me(Request $request): JsonResponse
    {
        return $this->success('Authenticated user.', $request->user());
    }

    #[OA\Post(
        path: '/api/auth/logout',
        tags: ['Authentication'],
        summary: 'Logout (invalidate the current token)',
        description: 'Blacklists the presented JWT so it cannot be reused.',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Logout successful'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function logout(): JsonResponse
    {
        try {
            if (JWTAuth::getToken()) {
                // getToken() already set the token on the instance;
                // invalidate() blacklists it (argument would be $forceForever).
                JWTAuth::invalidate();
            }
        } catch (JWTException) {
            // Token already expired or blacklisted — nothing left to invalidate.
        }

        return $this->success('Logout successful.');
    }

    /**
     * Shared shape of the register/login response payload.
     *
     * @return array<string, mixed>
     */
    private function tokenPayload(User $user, string $token): array
    {
        return [
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('jwt.claims.ttl') * 60,
        ];
    }
}
