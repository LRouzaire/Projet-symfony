<?php

namespace App\Form;

use App\Entity\Joueur;
use App\Entity\Equipe;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class JoueurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Informations du compte utilisateur
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'mapped' => false,
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'mapped' => false,
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'mapped' => false,
            ])
            ->add('password', PasswordType::class, [
                'label' => 'Mot de passe',
                'mapped' => false,
                'required' => false,
            ])

            // Informations sportives
            ->add('dateNaissance', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text',
            ])
            ->add('numMaillot', IntegerType::class, [
                'label' => 'Numéro de maillot',
            ])
            ->add('poste', TextType::class, [
                'label' => 'Poste',
            ])
            ->add('equipe', EntityType::class, [
                'class' => Equipe::class,
                'choice_label' => 'nom',
                'label' => 'Équipe',
                'placeholder' => 'Choisir une équipe',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Créer le joueur',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Joueur::class,
        ]);
    }
}
