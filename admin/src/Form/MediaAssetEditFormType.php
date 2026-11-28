<?php

declare(strict_types=1);

namespace App\Form;

use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class MediaAssetEditFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('originalFilename', TextType::class, [
                'label' => 'Display name',
                'help' => 'Admin label only; the R2 object key is unchanged.',
            ])
            ->add('altText', TextType::class, [
                'label' => 'Alt text',
                'required' => false,
                'help' => 'Describe the image for screen readers and when the file cannot be shown.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MediaAsset::class,
        ]);
    }
}