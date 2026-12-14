<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email')
            ->add('roles', ChoiceType::class, [
        'choices' => [
            'Utilisateur' => 'ROLE_USER',
            'Admin' => 'ROLE_ADMIN',
        ],
        'expanded' => true,   // boutons radio / checkbox
        'multiple' => true,   // plusieurs rôles possibles
        'label' => 'Rôles',
    ])
            ->add('plainPassword', \Symfony\Component\Form\Extension\Core\Type\PasswordType::class, [
                'mapped' => false,
                'label' => 'Mot de passe',
                'required' => $options['new_account'],
                'help' => $options['new_account'] ? 'Au moins 8 caractères.' : 'Laissez vide pour conserver le mot de passe actuel.',
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\Length(min: 8, max: 4096),
                    ...($options['new_account'] ? [new \Symfony\Component\Validator\Constraints\NotBlank()] : []),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'new_account' => false,
        ]);
    }
}
