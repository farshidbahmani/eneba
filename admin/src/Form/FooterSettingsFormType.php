<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Type\MediaPickerType;
use Marketplace\Persistence\Entity\Storefront\FooterSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FooterSettingsFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('logo', MediaPickerType::class, ['label' => 'Footer logo', 'required' => false])
            ->add('copyrightText', TextareaType::class, ['label' => 'Copyright text', 'required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => FooterSettings::class]);
    }
}