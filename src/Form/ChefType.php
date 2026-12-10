<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire d'ajout d'un chef de projet par l'administrateur (cahier des charges 7.12) :
 * nom et e-mail. Le mot de passe est généré automatiquement, il n'est pas dans le formulaire.
 */
class ChefType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'empty_data' => '',   // champ vide -> '' (et non null) : c'est la validation qui affichera l'erreur
                'constraints' => [
                    new Assert\NotBlank(message: 'Le nom est obligatoire.'),
                    new Assert\Length(max: 255, maxMessage: 'Le nom ne doit pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'empty_data' => '',
                'help' => 'Les identifiants de connexion seront envoyés à cette adresse.',
                'constraints' => [
                    new Assert\NotBlank(message: 'L\'adresse e-mail est obligatoire.'),
                    new Assert\Email(message: 'Cette adresse e-mail n\'est pas valide.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            // Refuse une adresse déjà utilisée par un autre compte
            'constraints' => [
                new UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cette adresse e-mail.'),
            ],
        ]);
    }
}
