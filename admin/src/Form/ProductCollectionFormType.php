<?php

declare(strict_types=1);

namespace App\Form;

use Marketplace\Persistence\Entity\Storefront\ProductCollection;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProductCollectionFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('slug', TextType::class, [
                'label' => 'Collection slug',
                'help' => 'Referenced by homepage product_rail sections (e.g. featured).',
            ])
            ->add('ruleType', ChoiceType::class, [
                'label' => 'Rule type',
                'choices' => [
                    'Sales rank (best sellers)' => ProductCollection::RULE_SALES_RANK,
                    'Deal curation' => ProductCollection::RULE_DEAL_CURATION,
                    'Manual curation' => ProductCollection::RULE_MANUAL,
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProductCollection::class,
        ]);
    }
}