<?php

namespace App\Form;

use App\Entity\Joueur;
use App\Entity\Entraineur;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ObjectifType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('description', TextareaType::class, [
                'label' => 'Description de l’objectif',
            ])
            ->add('dateEcheance', DateType::class, [
                'label' => 'Date d’échéance',
                'widget' => 'single_text',
                'required' => false,
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'À faire' => 'À faire',
                    'En cours' => 'En cours',
                    'Terminé' => 'Terminé',
                ],
            ])
            ->add('joueur', EntityType::class, [
                'class' => Joueur::class,
                'label' => 'Joueur concerné',
                'choice_label' => function (Joueur $joueur) {
                    return $joueur->getUtilisateur()->getPrenom()
                        . ' ' . $joueur->getUtilisateur()->getNom()
                        . ' - ' . $joueur->getEquipe()->getNom();
                },
                'query_builder' => function (EntityRepository $er) use ($options) {
                    return $er->createQueryBuilder('j')
                        ->innerJoin('j.equipe', 'e')
                        ->innerJoin('e.entrainements', 'entrainement')
                        ->where('entrainement.entraineur = :entraineur')
                        ->setParameter('entraineur', $options['entraineur'])
                        ->orderBy('j.id', 'ASC')
                        ->distinct();
                },
                'placeholder' => 'Choisir un joueur',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Enregistrer',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => \App\Entity\Objectif::class,
            'entraineur' => null,
        ]);

        $resolver->setAllowedTypes('entraineur', [Entraineur::class, 'null']);
    }
}
