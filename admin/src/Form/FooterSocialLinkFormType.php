<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Type\MediaPickerType;
use Marketplace\Persistence\Entity\Storefront\FooterSocialLink;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FooterSocialLinkFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, ['label' => 'Network name', 'help' => 'e.g. Twitter, Discord'])
            ->add('href', TextType::class, ['label' => 'Profile URL', 'help' => 'Full https:// URL'])
            ->add('icon', MediaPickerType::class, ['label' => 'Icon', 'required' => false])
            ->add('visible', CheckboxType::class, ['label' => 'Visible on storefront', 'required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => FooterSocialLink::class]);
    }
}