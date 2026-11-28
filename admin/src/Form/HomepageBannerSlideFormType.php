<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Type\MediaPickerType;
use Marketplace\Persistence\Entity\Storefront\BannerSlide;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class HomepageBannerSlideFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['include_sort_order']) {
            $builder->add('sortOrder', IntegerType::class, [
                'label' => 'Display order',
                'help' => 'Lower numbers appear first (leftmost on the homepage strip).',
            ]);
        }

        $builder
            ->add('collapsedImageMedia', MediaPickerType::class, [
                'label' => 'Collapsed image (200px panel)',
                'required' => false,
                'mapped' => false,
                'help' => 'Shown when the panel is collapsed. Use a narrow crop optimized for ~200px width.',
            ])
            ->add('expandedImageMedia', MediaPickerType::class, [
                'label' => 'Expanded image (active panel)',
                'required' => false,
                'mapped' => false,
                'help' => 'Shown when the panel is expanded (~1500px). Use a wide hero asset.',
            ])
            ->add('href', TextType::class, [
                'label' => 'Destination URL',
                'help' => 'Internal path (/products) or https:// external URL.',
            ])
            ->add('headline', TextType::class, [
                'label' => 'Headline (optional)',
                'required' => false,
                'help' => 'Shown on the expanded panel only.',
            ])
            ->add('visible', CheckboxType::class, [
                'label' => 'Enabled (eligible for storefront)',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BannerSlide::class,
            'include_sort_order' => true,
        ]);
        $resolver->setAllowedTypes('include_sort_order', 'bool');
    }
}