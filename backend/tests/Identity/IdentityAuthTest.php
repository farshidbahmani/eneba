<?php

declare(strict_types=1);

namespace App\Tests\Identity;

use App\Tests\Support\DatabasePreparer;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Identity\PasswordResetToken;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

/** F-AUTH acceptance criteria AC-040–047 (subset). */
final class IdentityAuthTest extends WebTestCase
{
    private static function prepare(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testCsrfToken(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/csrf-token');
        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($payload['csrfToken']);
    }

    public function testRegisterAndLogin(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'buyer+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);
        $register = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $registeredEmail = $register['email'];
        self::assertStringContainsString('@example.test', $registeredEmail);

        $client->restart();
        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/login',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => $registeredEmail, 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
    }

    public function testSessionSurvivesReload(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $email = 'session+'.bin2hex(random_bytes(4)).'@example.test';

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => $email, 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $client->request('GET', '/api/v1/auth/session');
        self::assertResponseIsSuccessful();
        $session = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($email, $session['email']);
    }

    public function testLoginWrongPasswordRejected(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $email = 'wrong-pw+'.bin2hex(random_bytes(4)).'@example.test';

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => $email, 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/login',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => $email, 'password' => 'wrongpassword99'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(401);
    }

    public function testPasswordResetConfirmWithToken(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $email = 'reset+'.bin2hex(random_bytes(4)).'@example.test';

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => $email, 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        /** @var Buyer $buyer */
        $buyer = $em->getRepository(Buyer::class)->findOneBy(['email' => $email]);
        self::assertNotNull($buyer);
        $rawToken = 'regression-reset-token-'.bin2hex(random_bytes(8));
        $em->persist(new PasswordResetToken(
            Uuid::v4(),
            $buyer,
            hash('sha256', $rawToken),
            new \DateTimeImmutable('+30 minutes'),
        ));
        $em->flush();
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/password-reset/confirm',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['token' => $rawToken, 'password' => 'newlongpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/login',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => $email, 'password' => 'newlongpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
    }

    public function testShortPasswordRejected(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'short@example.test', 'password' => 'short'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}