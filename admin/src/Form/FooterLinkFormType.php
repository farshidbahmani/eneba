<?php

declare(strict_types=1);

namespace App\Form;

use Marketplace\Persistence\Entity\Storefront\FooterColumn;
use Marketplace\Persistence\Entity\Storefront\FooterLink;
use Marketplace\Persistence\Storefront\FooterLinkKinds;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FooterLinkFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var FooterLink|null $current */
        $current = $options['data'] ?? null;
        $column = $options['column'];

        $builder
            ->add('label', TextType::class, ['label' => 'Label'])
            ->add('linkKind', ChoiceType::class, [
                'label' => 'Link type',
                'choices' => FooterLinkKinds::adminChoices(),
            ])
            ->add('href', TextType::class, [
                'label' => 'URL / path',
                'required' => false,
                'help' => 'Internal paths start with /. External uses https://. Leave empty for link groups.',
            ])
            ->add('visible', CheckboxType::class, ['label' => 'Visible on storefront', 'required' => false])
            ->add('parent', EntityType::class, [
                'class' => FooterLink::class,
                'choice_label' => 'label',
                'label' => 'Parent link',
                'required' => false,
                'placeholder' => '— Top level —',
                'query_builder' => static function ($repository) use ($column, $current) {
                    $qb = $repository->createQueryBuilder('l')
                        ->where('l.column = :column')
                        ->andWhere('l.linkKind = :group')
                        ->setParameter('column', $column)
                        ->setParameter('group', FooterLinkKinds::LINK_GROUP)
                        ->orderBy('l.sortOrder', 'ASC');
                    if ($current instanceof FooterLink) {
                        $qb->andWhere('l.id != :self')->setParameter('self', $current->getId());
                    }

                    return $qb;
                },
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FooterLink::class,
        ]);
        $resolver->setRequired('column');
        $resolver->setAllowedTypes('column', FooterColumn::class);
    }
}