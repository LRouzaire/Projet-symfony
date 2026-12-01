<?php

namespace App\Form;

use App\Entity\Equipe;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EquipeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de l’équipe',
            ])
            ->add('categorie', TextType::class, [
                'label' => 'Catégorie (U13, U15, U18, Seniors...)',
            ])
            ->add('championnat', TextType::class, [
                'label' => 'Championnat',
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Créer l’équipe',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Equipe::class,
        ]);
    }
}
