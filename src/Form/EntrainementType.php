<?php

namespace App\Form;

use App\Entity\Entrainement;
use App\Entity\Entraineur;
use App\Entity\Equipe;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EntrainementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateEntrainement', DateType::class, [
                'label' => 'Date de l’entraînement',
                'widget' => 'single_text',
            ])
            ->add('heure', TimeType::class, [
                'label' => 'Heure',
                'widget' => 'single_text',
            ])
            ->add('lieu', TextType::class, [
                'label' => 'Lieu',
            ])
            ->add('objectif', TextareaType::class, [
                'label' => 'Objectif de la séance',
                'required' => false,
            ])
            ->add('entraineur', EntityType::class, [
                'class' => Entraineur::class,
                'choice_label' => function (Entraineur $entraineur) {
                    return $entraineur->getUtilisateur()->getPrenom()
                        . ' ' . $entraineur->getUtilisateur()->getNom();
                },
                'label' => 'Entraîneur',
                'placeholder' => 'Choisir un entraîneur',
            ])
            ->add('equipe', EntityType::class, [
                'class' => Equipe::class,
                'choice_label' => 'nom',
                'label' => 'Équipe',
                'placeholder' => 'Choisir une équipe',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Enregistrer',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Entrainement::class,
        ]);
    }
}
