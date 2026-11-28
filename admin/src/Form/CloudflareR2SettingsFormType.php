<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CloudflareR2SettingsFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('account_id', TextType::class, [
                'label' => 'Account ID',
                'required' => false,
            ])
            ->add('bucket_name', TextType::class, [
                'label' => 'Bucket name',
                'required' => false,
            ])
            ->add('endpoint', TextType::class, [
                'label' => 'S3 API endpoint',
                'required' => false,
                'help' => 'e.g. https://<account_id>.r2.cloudflarestorage.com',
            ])
            ->add('public_url', UrlType::class, [
                'label' => 'Public URL (CDN / custom domain)',
                'required' => false,
                'default_protocol' => 'https',
            ])
            ->add('access_key_id', TextType::class, [
                'label' => 'Access key ID',
                'required' => false,
                'help' => 'Leave blank to keep the current value.',
            ])
            ->add('secret_access_key', PasswordType::class, [
                'label' => 'Secret access key',
                'required' => false,
                'always_empty' => true,
                'help' => 'Leave blank to keep the current value. Never exposed via public APIs.',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}