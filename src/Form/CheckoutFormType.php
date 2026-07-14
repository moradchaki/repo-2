<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class CheckoutFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('street', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter your street address.'),
                ],
                'attr' => ['placeholder' => '123 Main Street', 'class' => 'px-4 py-3 rounded-xl border-none bg-surface-container-highest focus:ring-2 focus:ring-primary outline-none transition-all w-full'],
            ])
            ->add('city', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter your city.'),
                ],
                'attr' => ['placeholder' => 'New York', 'class' => 'px-4 py-3 rounded-xl border-none bg-surface-container-highest focus:ring-2 focus:ring-primary outline-none transition-all w-full'],
            ])
            ->add('postalCode', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter your postal code.'),
                ],
                'attr' => ['placeholder' => '10001', 'class' => 'px-4 py-3 rounded-xl border-none bg-surface-container-highest focus:ring-2 focus:ring-primary outline-none transition-all w-full'],
            ])
            ->add('country', CountryType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please select your country.'),
                ],
                'attr' => ['class' => 'px-4 py-3 rounded-xl border-none bg-surface-container-highest focus:ring-2 focus:ring-primary outline-none transition-all w-full'],
                'placeholder' => 'Select your country',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
