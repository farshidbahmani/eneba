<?php

declare(strict_types=1);

namespace App\Form;

use Marketplace\Persistence\Catalog\OfferAvailability;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Catalog\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Uid\Uuid;

final class OfferFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('sellerName', TextType::class, [
                'label' => 'Seller name',
            ])
            ->add('priceCents', IntegerType::class, [
                'label' => 'Price (cents)',
                'help' => 'Integer minor units (e.g. 1999 = €19.99).',
            ])
            ->add('availability', ChoiceType::class, [
                'label' => 'Availability',
                'choices' => array_combine(OfferAvailability::ALL, OfferAvailability::ALL),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Offer::class,
            'empty_data' => static function (FormInterface $form): Offer {
                $product = $form->getParent()?->getParent()?->getData();
                if (!$product instanceof Product) {
                    throw new \LogicException('Product context missing for new offer.');
                }

                return new Offer(Uuid::v7(), $product);
            },
        ]);
    }
}