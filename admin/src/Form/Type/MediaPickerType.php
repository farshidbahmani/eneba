<?php

declare(strict_types=1);

namespace App\Form\Type;

use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class MediaPickerType extends AbstractType
{
    public function getParent(): string
    {
        return EntityType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'class' => MediaAsset::class,
            'choice_label' => 'originalFilename',
            'placeholder' => '— None —',
            'media_picker_multiple' => false,
        ]);
        $resolver->setAllowedTypes('media_picker_multiple', 'bool');
    }

    public function getBlockPrefix(): string
    {
        return 'media_picker';
    }
}