<?php

namespace App\Form;

use App\Entity\Competition;
use App\Entity\Entraineur;
use App\Entity\Equipe;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class InscriptionCompetitionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('competition', EntityType::class, [
                'class' => Competition::class,
                'choice_label' => 'nom',
                'label' => 'Compétition',
                'placeholder' => 'Choisir une compétition',
            ])
            ->add('equipe', EntityType::class, [
                'class' => Equipe::class,
                'choice_label' => 'nom',
                'label' => 'Équipe à inscrire',
                'placeholder' => 'Choisir une équipe',
                'query_builder' => function (EntityRepository $er) use ($options) {
                    return $er->createQueryBuilder('e')
                        ->innerJoin('e.entrainements', 'entrainement')
                        ->where('entrainement.entraineur = :entraineur')
                        ->setParameter('entraineur', $options['entraineur'])
                        ->orderBy('e.nom', 'ASC')
                        ->distinct();
                },
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Inscrire l’équipe',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'entraineur' => null,
        ]);

        $resolver->setAllowedTypes('entraineur', [Entraineur::class, 'null']);
    }
}
