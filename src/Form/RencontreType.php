<?php

namespace App\Form;

use App\Entity\Competition;
use App\Entity\Equipe;
use App\Entity\Rencontre;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RencontreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateMatch', DateType::class, [
                'label' => 'Date du match',
                'widget' => 'single_text',
            ])
            ->add('lieu', TextType::class, [
                'label' => 'Lieu du match',
            ])
            ->add('scoreDomicile', IntegerType::class, [
                'label' => 'Score de l’équipe à domicile',
                'required' => false,
            ])
            ->add('scoreExterieur', IntegerType::class, [
                'label' => 'Score de l’équipe extérieure',
                'required' => false,
            ])
            ->add('competition', EntityType::class, [
                'class' => Competition::class,
                'choice_label' => 'nom',
                'label' => 'Compétition',
                'placeholder' => 'Choisir une compétition',
            ])
            ->add('equipeDomicile', EntityType::class, [
                'class' => Equipe::class,
                'choice_label' => 'nom',
                'label' => 'Équipe à domicile',
                'placeholder' => 'Choisir une équipe',
            ])
            ->add('equipeExterieure', EntityType::class, [
                'class' => Equipe::class,
                'choice_label' => 'nom',
                'label' => 'Équipe extérieure',
                'placeholder' => 'Choisir une équipe',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Enregistrer',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Rencontre::class,
        ]);
    }
}
