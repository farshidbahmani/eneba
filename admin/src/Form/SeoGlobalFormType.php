<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Type\MediaPickerType;
use Marketplace\Persistence\Entity\Cms\SeoGlobal;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SeoGlobalFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('defaultMetaTitle', TextType::class, ['label' => 'Default meta title', 'required' => false])
            ->add('defaultMetaDescription', TextareaType::class, ['label' => 'Default meta description', 'required' => false])
            ->add('defaultKeywords', TextType::class, ['label' => 'Default keywords', 'required' => false])
            ->add('ogTitle', TextType::class, ['label' => 'Open Graph title', 'required' => false])
            ->add('ogDescription', TextareaType::class, ['label' => 'Open Graph description', 'required' => false])
            ->add('ogImage', MediaPickerType::class, [
                'label' => 'Open Graph image',
                'required' => false,
            ])
            ->add('twitterCard', TextType::class, ['label' => 'Twitter/X card type', 'required' => false])
            ->add('twitterTitle', TextType::class, ['label' => 'Twitter/X title', 'required' => false])
            ->add('twitterDescription', TextareaType::class, ['label' => 'Twitter/X description', 'required' => false])
            ->add('canonicalBaseUrl', TextType::class, ['label' => 'Canonical base URL', 'required' => false])
            ->add('robotsDirective', TextType::class, ['label' => 'Robots directive', 'required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SeoGlobal::class,
        ]);
    }
}