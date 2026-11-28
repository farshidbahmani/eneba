<?php

declare(strict_types=1);

namespace App\Form;

use Marketplace\Persistence\Catalog\CatalogFacets;
use Marketplace\Persistence\Entity\Catalog\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProductFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Title'])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 6],
            ])
            ->add('productType', ChoiceType::class, [
                'label' => 'Product type',
                'choices' => array_combine(CatalogFacets::PRODUCT_TYPES, CatalogFacets::PRODUCT_TYPES),
            ])
            ->add('platform', ChoiceType::class, [
                'label' => 'Platform',
                'choices' => array_combine(CatalogFacets::PLATFORMS, CatalogFacets::PLATFORMS),
            ])
            ->add('region', ChoiceType::class, [
                'label' => 'Region',
                'choices' => array_combine(CatalogFacets::REGIONS, CatalogFacets::REGIONS),
            ])
            ->add('genre', ChoiceType::class, [
                'label' => 'Genre',
                'choices' => array_combine(CatalogFacets::GENRES, CatalogFacets::GENRES),
            ])
            ->add('thumbnailUrl', TextType::class, [
                'label' => 'Thumbnail URL',
                'help' => 'Absolute URL for listings (ADR-0015). Use “Pick from library” for R2 CDN URLs.',
                'attr' => ['data-media-url-picker' => '1'],
            ])
            ->add('fullCoverUrl', TextType::class, [
                'label' => 'Full cover URL',
                'help' => 'PDP hero image URL.',
                'attr' => ['data-media-url-picker' => '1'],
            ])
            ->add('releaseDate', DateType::class, [
                'label' => 'Release date',
                'widget' => 'single_text',
            ])
            ->add('publisher', TextType::class, ['label' => 'Publisher'])
            ->add('developer', TextType::class, [
                'label' => 'Developer (optional)',
                'required' => false,
            ])
            ->add('salesCount', IntegerType::class, [
                'label' => 'Sales count (homepage ranking)',
            ])
            ->add('isDeal', CheckboxType::class, [
                'label' => 'Featured as deal',
                'required' => false,
            ])
            ->add('referencePriceCents', IntegerType::class, [
                'label' => 'Reference price (cents, optional)',
                'required' => false,
                'help' => 'Optional compare-at price for discount display.',
            ])
            ->add('offers', CollectionType::class, [
                'entry_type' => OfferFormType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => false,
                'prototype' => true,
                'delete_empty' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}