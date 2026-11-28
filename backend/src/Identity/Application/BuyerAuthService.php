<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Order\Application\CartMergeService;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Symfony\Component\HttpFoundation\RequestStack;
use Marketplace\Persistence\Entity\Identity\PasswordResetToken;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class BuyerAuthService
{
    private const LOCKOUT_ATTEMPTS = 10;
    private const LOCKOUT_MINUTES = 15;
    private const RESET_TTL_MINUTES = 60;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly PasswordPolicy $passwordPolicy,
        private readonly BuyerAuthenticator $authenticator,
        private readonly MailerInterface $mailer,
        private readonly CartMergeService $cartMerge,
        private readonly RequestStack $requestStack,
        private readonly string $mailerFrom,
        private readonly string $frontendBaseUrl,
    ) {
    }

    /**
     * @return array{buyerId: string, email: string}|string error detail
     */
    public function register(string $email, string $password): array|string
    {
        $policyError = $this->passwordPolicy->validate($password);
        if ($policyError !== null) {
            return $policyError;
        }

        $normalized = mb_strtolower(trim($email));
        if ($normalized === '' || !filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            return 'Invalid email address.';
        }

        $existing = $this->entityManager->getRepository(Buyer::class)->findOneBy(['email' => $normalized]);
        if ($existing !== null) {
            return 'An account with this email already exists.';
        }

        $buyer = new Buyer(Uuid::v4());
        $buyer->setEmail($normalized);
        $buyer->setPassword($this->passwordHasher->hashPassword($buyer, $password));
        $this->entityManager->persist($buyer);
        $this->entityManager->flush();

        $this->mergeGuestCart($buyer);
        $this->authenticator->login($buyer);

        return [
            'buyerId' => $buyer->getId()->toRfc4122(),
            'email' => $buyer->getEmail(),
        ];
    }

    /**
     * @return array{buyerId: string, email: string}|null
     */
    public function currentSession(): ?array
    {
        $buyer = $this->authenticator->currentBuyer();
        if ($buyer === null) {
            return null;
        }

        return [
            'buyerId' => $buyer->getId()->toRfc4122(),
            'email' => $buyer->getEmail(),
        ];
    }

    /**
     * @return array{buyerId: string, email: string}|null
     */
    public function login(string $email, string $password): ?array
    {
        $policyError = $this->passwordPolicy->validate($password);
        if ($policyError !== null) {
            return null;
        }

        $buyer = $this->entityManager->getRepository(Buyer::class)->findOneBy([
            'email' => mb_strtolower(trim($email)),
        ]);
        if ($buyer === null) {
            return null;
        }

        $now = new \DateTimeImmutable();
        if ($buyer->isLoginLocked($now)) {
            return null;
        }

        if (!$this->passwordHasher->isPasswordValid($buyer, $password)) {
            $attempts = $buyer->getFailedLoginAttempts() + 1;
            $buyer->setFailedLoginAttempts($attempts);
            if ($attempts >= self::LOCKOUT_ATTEMPTS) {
                $buyer->setLockedUntil($now->modify('+'.self::LOCKOUT_MINUTES.' minutes'));
                $buyer->setFailedLoginAttempts(0);
            }
            $this->entityManager->flush();

            return null;
        }

        $buyer->setFailedLoginAttempts(0);
        $buyer->setLockedUntil(null);
        $this->entityManager->flush();

        $this->mergeGuestCart($buyer);
        $this->authenticator->login($buyer);

        return [
            'buyerId' => $buyer->getId()->toRfc4122(),
            'email' => $buyer->getEmail(),
        ];
    }

    public function logout(): void
    {
        $this->authenticator->logout();
    }

    public function requestPasswordReset(string $email): void
    {
        $normalized = mb_strtolower(trim($email));
        if ($normalized === '' || !filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $buyer = $this->entityManager->getRepository(Buyer::class)->findOneBy(['email' => $normalized]);
        if ($buyer === null) {
            return;
        }

        $rawToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $hash = hash('sha256', $rawToken);
        $expires = new \DateTimeImmutable('+'.self::RESET_TTL_MINUTES.' minutes');
        $entity = new PasswordResetToken(Uuid::v4(), $buyer, $hash, $expires);
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        $resetUrl = rtrim($this->frontendBaseUrl, '/').'/reset-password?token='.urlencode($rawToken);
        $message = (new Email())
            ->from($this->mailerFrom)
            ->to($buyer->getEmail())
            ->subject('Reset your password')
            ->text("Use this link to reset your password: {$resetUrl}");
        $this->mailer->send($message);
    }

    public function confirmPasswordReset(string $token, string $password): ?string
    {
        $policyError = $this->passwordPolicy->validate($password);
        if ($policyError !== null) {
            return $policyError;
        }

        $hash = hash('sha256', $token);
        $now = new \DateTimeImmutable();
        /** @var PasswordResetToken|null $record */
        $record = $this->entityManager->getRepository(PasswordResetToken::class)->findOneBy([
            'tokenHash' => $hash,
        ]);
        if ($record === null || !$record->isUsable($now)) {
            return 'Invalid or expired reset token.';
        }

        $buyer = $record->getBuyer();
        $buyer->setPassword($this->passwordHasher->hashPassword($buyer, $password));
        $record->markUsed($now);

        /** @var list<PasswordResetToken> $outstanding */
        $outstanding = $this->entityManager->getRepository(PasswordResetToken::class)->findBy([
            'buyer' => $buyer,
        ]);
        foreach ($outstanding as $row) {
            if ($row->getUsedAt() === null) {
                $row->markUsed($now);
            }
        }

        $this->entityManager->flush();

        return null;
    }

    private function mergeGuestCart(Buyer $buyer): void
    {
        $sessionId = $this->requestStack->getSession()->getId();
        $this->cartMerge->mergeGuestIntoBuyer($sessionId, $buyer);
    }
}