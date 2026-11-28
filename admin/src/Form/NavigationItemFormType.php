<?php

declare(strict_types=1);

namespace App\Form;

use Marketplace\Persistence\Entity\Storefront\NavigationItem;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class NavigationItemFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var NavigationItem|null $current */
        $current = $options['data'] ?? null;

        $builder
            ->add('label', TextType::class, ['label' => 'Label'])
            ->add('linkKind', ChoiceType::class, [
                'label' => 'Link type',
                'choices' => NavigationLinkKinds::adminChoices(),
            ])
            ->add('href', TextType::class, [
                'label' => 'URL / path',
                'required' => false,
                'help' => 'Internal: /products or /products?genre=rpg. External: full https:// URL. Leave empty for dropdown-only parents.',
            ])
            ->add('visible', CheckboxType::class, [
                'label' => 'Visible on storefront',
                'required' => false,
            ])
            ->add('parent', EntityType::class, [
                'class' => NavigationItem::class,
                'choice_label' => 'label',
                'label' => 'Parent item',
                'required' => false,
                'placeholder' => '— Top level —',
                'query_builder' => static function ($repository) use ($current) {
                    $qb = $repository->createQueryBuilder('n')
                        ->where('n.parent IS NULL')
                        ->orderBy('n.sortOrder', 'ASC')
                        ->addOrderBy('n.label', 'ASC');
                    if ($current instanceof NavigationItem && $current->getId() !== null) {
                        $qb->andWhere('n.id != :self')
                            ->setParameter('self', $current->getId());
                    }

                    return $qb;
                },
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => NavigationItem::class,
        ]);
    }
}