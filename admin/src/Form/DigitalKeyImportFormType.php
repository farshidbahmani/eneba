<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

final class DigitalKeyImportFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plaintextKeys', TextareaType::class, [
                'label' => 'Plaintext keys (one per line)',
                'help' => 'Keys are encrypted immediately and never stored in plaintext. Max 500 lines per import.',
                'attr' => ['rows' => 12, 'class' => 'admin-input', 'autocomplete' => 'off', 'spellcheck' => 'false'],
                'constraints' => [new NotBlank(message: 'Paste at least one key.')],
            ])
            ->add('submit', SubmitType::class, ['label' => 'Import and encrypt']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_token_id' => 'digital_key_import',
        ]);
    }
}