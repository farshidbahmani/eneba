<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Type\MediaPickerType;
use Marketplace\Persistence\Entity\Cms\SiteSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SiteSettingsFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('websiteName', TextType::class, [
                'label' => 'Website name',
                'help' => 'Shown in the browser title bar and header when no page-specific title exists.',
            ])
            ->add('websiteTagline', TextType::class, [
                'label' => 'Tagline',
                'required' => false,
                'help' => 'Short phrase under the site name, if your theme displays it.',
            ])
            ->add('logo', MediaPickerType::class, [
                'label' => 'Logo',
                'required' => false,
            ])
            ->add('favicon', MediaPickerType::class, [
                'label' => 'Favicon',
                'required' => false,
            ])
            ->add('defaultLocale', TextType::class, [
                'label' => 'Default language (locale code)',
                'help' => 'BCP 47 tag, e.g. en or en-US.',
            ])
            ->add('defaultCurrency', TextType::class, [
                'label' => 'Default currency (ISO 4217)',
                'help' => 'Three-letter code, e.g. EUR or USD.',
            ])
            ->add('contactEmail', EmailType::class, ['label' => 'Contact email', 'required' => false])
            ->add('copyrightText', TextareaType::class, ['label' => 'Copyright text', 'required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SiteSettings::class,
        ]);
    }
}