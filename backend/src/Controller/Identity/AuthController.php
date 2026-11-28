<?php

declare(strict_types=1);

namespace App\Controller\Identity;

use App\Discovery\Application\DiscoveryProblemResponseFactory;
use App\Identity\Application\BuyerAuthService;
use App\Identity\Application\CsrfGuard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AuthController extends AbstractController
{
    public function __construct(
        private readonly BuyerAuthService $auth,
        private readonly CsrfGuard $csrf,
        private readonly DiscoveryProblemResponseFactory $problems,
    ) {
    }

    #[Route('/api/v1/csrf-token', name: 'identity_csrf_token_get', methods: ['GET'])]
    public function csrfToken(): JsonResponse
    {
        return new JsonResponse(['csrfToken' => $this->csrf->issueToken()]);
    }

    #[Route('/api/v1/auth/session', name: 'identity_auth_session', methods: ['GET'])]
    public function session(): JsonResponse
    {
        $payload = $this->auth->currentSession();
        if ($payload === null) {
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }

        return new JsonResponse($payload);
    }

    #[Route('/api/v1/auth/register', name: 'identity_auth_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        $payload = $this->readCredentials($request);
        if ($payload === null) {
            return $this->problems->validation($request, 'Invalid credentials payload.');
        }

        $result = $this->auth->register($payload['email'], $payload['password']);
        if (\is_string($result)) {
            return $this->problems->validation($request, $result);
        }

        return new JsonResponse($result, Response::HTTP_CREATED);
    }

    #[Route('/api/v1/auth/login', name: 'identity_auth_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        $payload = $this->readCredentials($request);
        if ($payload === null) {
            return $this->problems->validation($request, 'Invalid credentials payload.');
        }

        $result = $this->auth->login($payload['email'], $payload['password']);
        if ($result === null) {
            return $this->problems->authFailed($request);
        }

        return new JsonResponse($result, Response::HTTP_OK);
    }

    #[Route('/api/v1/auth/logout', name: 'identity_auth_logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        $this->auth->logout();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/auth/password-reset/request', name: 'identity_password_reset_request', methods: ['POST'])]
    public function passwordResetRequest(Request $request): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        $data = json_decode($request->getContent() ?: '{}', true);
        $email = \is_array($data) && isset($data['email']) && \is_string($data['email']) ? $data['email'] : '';
        $this->auth->requestPasswordReset($email);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/auth/password-reset/confirm', name: 'identity_password_reset_confirm', methods: ['POST'])]
    public function passwordResetConfirm(Request $request): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        $data = json_decode($request->getContent() ?: '{}', true);
        if (!\is_array($data) || !isset($data['token'], $data['password']) || !\is_string($data['token']) || !\is_string($data['password'])) {
            return $this->problems->validation($request, 'Invalid reset payload.');
        }

        $error = $this->auth->confirmPasswordReset($data['token'], $data['password']);
        if ($error !== null) {
            return $this->problems->validation($request, $error);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array{email: string, password: string}|null
     */
    private function readCredentials(Request $request): ?array
    {
        $data = json_decode($request->getContent() ?: '{}', true);
        if (!\is_array($data) || !isset($data['email'], $data['password']) || !\is_string($data['email']) || !\is_string($data['password'])) {
            return null;
        }

        return ['email' => $data['email'], 'password' => $data['password']];
    }
}