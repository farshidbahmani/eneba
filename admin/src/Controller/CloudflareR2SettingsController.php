<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\CloudflareR2SettingsFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Cms\SettingRepository;
use App\Service\Cms\SettingSecretFieldMap;
use App\Service\Cms\SettingValueProtector;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Cms\SettingDefaults;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/settings/cloudflare-r2')]
#[IsGranted('ROLE_SUPER_ADMIN')]
final class CloudflareR2SettingsController extends AbstractController
{
    public function __construct(
        private readonly SettingRepository $settingRepository,
        private readonly SettingValueProtector $valueProtector,
        private readonly SettingSecretFieldMap $secretFieldMap,
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_settings_cloudflare_r2', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $key = SettingDefaults::KEY_CLOUDFLARE_R2;
        $setting = $this->settingRepository->getOrCreateByKey($key);
        $storedValue = $setting->getValue();

        $formData = $this->formViewFromStored($storedValue);
        $form = $this->createForm(CloudflareR2SettingsFormType::class, $formData);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array<string, string|null> $submitted */
            $submitted = $form->getData();
            $merged = $this->mergeSubmitted($submitted, $storedValue);
            $setting->setValue($this->valueProtector->encryptForStorage($key, $merged));
            $this->entityManager->flush();
            $this->auditLogger->record($user, 'setting', $key, 'update');
            $this->addFlash('success', 'Cloudflare R2 settings saved.');

            return $this->redirectToRoute('admin_settings_cloudflare_r2');
        }

        if ($this->valueProtector->hasUndecryptableSecrets($key, $storedValue)) {
            $this->addFlash('warning', 'Stored credentials cannot be decrypted with the current APP_SECRET / SETTING_ENCRYPTION_KEY. Re-enter access key and secret access key and save to fix.');
        }

        return $this->render('admin/settings/cloudflare_r2.html.twig', [
            'form' => $form,
            'hasStoredCredentials' => $this->hasStoredSecrets($storedValue),
        ]);
    }

    /** @param array<string, mixed> $storedValue */
    private function formViewFromStored(array $storedValue): array
    {
        $view = SettingDefaults::cloudflareR2();
        $secretFields = $this->secretFieldMap->secretFieldsFor(SettingDefaults::KEY_CLOUDFLARE_R2);

        foreach (array_keys($view) as $field) {
            $value = $storedValue[$field] ?? '';
            if (!\is_string($value)) {
                continue;
            }
            if (\in_array($field, $secretFields, true)) {
                $view[$field] = '';

                continue;
            }
            if (!$this->valueProtector->isEncrypted($value)) {
                $view[$field] = $value;
            }
        }

        return $view;
    }

    /**
     * @param array<string, string|null> $submitted
     * @param array<string, mixed>       $storedValue
     *
     * @return array<string, string>
     */
    private function mergeSubmitted(array $submitted, array $storedValue): array
    {
        $merged = SettingDefaults::cloudflareR2();
        $secretFields = $this->secretFieldMap->secretFieldsFor(SettingDefaults::KEY_CLOUDFLARE_R2);

        foreach (array_keys($merged) as $field) {
            $new = $submitted[$field] ?? '';
            $new = \is_string($new) ? trim($new) : '';
            $stored = $storedValue[$field] ?? '';
            $stored = \is_string($stored) ? $stored : '';

            if ($new !== '') {
                $merged[$field] = $new;

                continue;
            }

            if ($stored !== '') {
                if (\in_array($field, $secretFields, true) && $this->valueProtector->isEncrypted($stored)) {
                    $merged[$field] = $stored;
                } elseif (!\in_array($field, $secretFields, true)) {
                    $merged[$field] = $stored;
                }
            }
        }

        return $merged;
    }

    /** @param array<string, mixed> $storedValue */
    private function hasStoredSecrets(array $storedValue): bool
    {
        foreach ($this->secretFieldMap->secretFieldsFor(SettingDefaults::KEY_CLOUDFLARE_R2) as $field) {
            $v = $storedValue[$field] ?? '';
            if (\is_string($v) && $v !== '') {
                return true;
            }
        }

        return false;
    }
}