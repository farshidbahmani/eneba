<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Cms\SettingDefaults;
use Marketplace\Persistence\Entity\Cms\Setting;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CloudflareR2SettingsTest extends WebTestCase
{
    public function testSuperAdminCanSaveCloudflareR2Setting(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var \Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'r2-admin@example.test', 'valid-password-1', AdminRole::SUPER_ADMIN);

        $crawler = $client->request('GET', '/login');
        $loginForm = $crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'r2-admin@example.test',
            'login_form[password]' => 'valid-password-1',
        ]);
        $client->submit($loginForm);

        $crawler = $client->request('GET', '/settings/cloudflare-r2');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save R2 settings')->form();
        $prefix = $form->getName();
        $form[$prefix.'[account_id]'] = 'acc-test';
        $form[$prefix.'[bucket_name]'] = 'media-bucket';
        $form[$prefix.'[endpoint]'] = 'https://example.r2.cloudflarestorage.com';
        $form[$prefix.'[public_url]'] = 'https://cdn.example.test';
        $form[$prefix.'[access_key_id]'] = 'AKIA-TEST-KEY';
        $form[$prefix.'[secret_access_key]'] = 'super-secret-value';
        $client->submit($form);
        self::assertResponseRedirects('/settings/cloudflare-r2');

        $setting = $em->getRepository(Setting::class)->findOneBy(['key' => SettingDefaults::KEY_CLOUDFLARE_R2]);
        self::assertInstanceOf(Setting::class, $setting);
        $value = $setting->getValue();
        self::assertSame('acc-test', $value['account_id']);
        self::assertSame('media-bucket', $value['bucket_name']);
        self::assertStringStartsWith('enc1:', (string) ($value['secret_access_key'] ?? ''));
    }
}