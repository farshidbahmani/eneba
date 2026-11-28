<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class DiscoveryProblemResponseFactory
{
    public function __construct(
        private readonly string $canonicalAppUrl,
    ) {
    }

    public function invalidFilter(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/discovery/invalid-filter',
            'Invalid product listing filter or sort',
            $detail,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public function invalidQuery(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/discovery/invalid-query',
            'Invalid discovery search query',
            $detail,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public function invalidPagination(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/pagination/invalid-query',
            'Invalid pagination parameters',
            $detail,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public function invalidUuid(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/validation/invalid-uuid',
            'Malformed UUID',
            $detail,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public function authFailed(Request $request): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/identity/auth-failed',
            'Authentication failed',
            'Invalid credentials.',
            Response::HTTP_UNAUTHORIZED,
        );
    }

    public function csrfInvalid(Request $request): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/security/csrf-invalid',
            'CSRF validation failed',
            'Missing or invalid CSRF token.',
            Response::HTTP_FORBIDDEN,
        );
    }

    public function validation(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/validation/invalid-request',
            'Validation failed',
            $detail,
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public function notFound(Request $request, string $detail = 'Resource not found.'): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/not-found',
            'Resource not found',
            $detail,
            Response::HTTP_NOT_FOUND,
        );
    }

    private function problem(
        Request $request,
        string $relativeType,
        string $title,
        string $detail,
        int $status,
    ): JsonResponse {
        $base = rtrim($this->canonicalAppUrl, '/');
        $instance = $base.$request->getRequestUri();

        $body = [
            'type' => $base.$relativeType,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => $instance,
        ];

        return new JsonResponse($body, $status, ['Content-Type' => 'application/problem+json']);
    }
}