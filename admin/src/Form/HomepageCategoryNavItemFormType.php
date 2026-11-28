<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Type\MediaPickerType;
use Marketplace\Persistence\Entity\Storefront\HomepageCategoryNavItem;
use Marketplace\Persistence\Storefront\HomepageCategoryNavIconTypes;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class HomepageCategoryNavItemFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, [
                'label' => 'Display label',
            ])
            ->add('iconType', ChoiceType::class, [
                'mapped' => false,
                'label' => 'Icon source',
                'choices' => HomepageCategoryNavIconTypes::adminChoices(),
                'expanded' => true,
                'help' => 'Use a media library image (CDN) or paste sanitized inline SVG markup.',
            ])
            ->add('iconMedia', MediaPickerType::class, [
                'label' => 'Icon image',
                'required' => false,
                'mapped' => false,
                'attr' => ['class' => 'js-category-nav-icon-image'],
                'help' => 'Square icons work best (~48–64px).',
            ])
            ->add('iconSvgMarkup', TextareaType::class, [
                'label' => 'Inline SVG markup',
                'required' => false,
                'mapped' => false,
                'attr' => [
                    'class' => 'js-category-nav-icon-svg admin-code-input',
                    'rows' => 10,
                    'spellcheck' => 'false',
                    'placeholder' => '<svg viewBox="0 0 24 24" ...>...</svg>',
                ],
                'help' => 'Paste the root <svg> element only. Scripts and unsafe attributes are removed on save.',
            ])
            ->add('linkKind', ChoiceType::class, [
                'label' => 'Link type',
                'choices' => NavigationLinkKinds::homepageCategoryNavChoices(),
            ])
            ->add('href', TextType::class, [
                'label' => 'Destination URL / path',
                'help' => 'Internal: /products or /products?genre=rpg. External: full https:// URL.',
            ])
            ->add('visible', CheckboxType::class, [
                'label' => 'Enabled on storefront',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => HomepageCategoryNavItem::class,
        ]);
    }
}