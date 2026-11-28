<?php

declare(strict_types=1);

namespace App\Form;

use Marketplace\Persistence\Entity\Cms\SeoPage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SeoPageFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('pathPattern', TextType::class, [
                'label' => 'Path pattern',
                'help' => 'SPA path such as / or /products',
            ])
            ->add('metaTitle', TextType::class, ['label' => 'Meta title', 'required' => false])
            ->add('metaDescription', TextareaType::class, ['label' => 'Meta description', 'required' => false])
            ->add('keywords', TextType::class, ['label' => 'Keywords', 'required' => false])
            ->add('robotsDirective', TextType::class, ['label' => 'Robots directive', 'required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SeoPage::class,
        ]);
    }
}