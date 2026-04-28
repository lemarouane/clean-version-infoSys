<?php

namespace App\Form;

use App\Entity\JuryMember;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class JuryMemberType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('juryNomArabe', TextType::class, [
                'label' => 'Nom (Arabe)',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('juryPrenomArabe', TextType::class, [
                'label' => 'Prénom (Arabe)',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('juryNomFr', TextType::class, [
                'label' => 'Nom (Français)',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('juryPrenomFr', TextType::class, [
                'label' => 'Prénom (Français)',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('roleJury', ChoiceType::class, [
                'label' => 'Rôle dans le jury',
                'choices' => [
                    'Président' => 'Président',
                    'Rapporteur' => 'Rapporteur',
                ],
                'multiple' => true,
                'expanded' => true,
                'attr' => ['class' => 'role-jury-toggle'],
            ])
            ->add('etablissement', TextType::class, [
                'label' => 'Établissement',
                'attr' => ['class' => 'form-control'],
                'data' => 'ENSA de Tanger',
            ])
            ->add('etablissementArabe', TextType::class, [
                'label' => 'Établissement (Arabe)',
                'attr' => ['class' => 'form-control'],
                'data' => 'المدرسة الوطنية للعلوم التطبيقية بطنجة',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => JuryMember::class,
        ]);
    }



    
}