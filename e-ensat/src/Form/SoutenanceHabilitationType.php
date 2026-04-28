<?php

namespace App\Form;

use App\Entity\SoutenanceHabilitation;
use App\Entity\JuryMember;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class SoutenanceHabilitationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('theme', TextType::class, [
                'label' => 'Thème',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('discipline', TextType::class, [
                'label' => 'Discipline',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('specialite', TextType::class, [
                'label' => 'Spécialité',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('specialiteArabe', TextType::class, [
                'label' => 'Spécialité (Arabe)',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('province_fr', TextType::class, [
                'label' => 'Province (Français)',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('province_ar', TextType::class, [
                'label' => 'Province (Arabe)',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('personnel', HiddenType::class, [
                'mapped' => false,
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom du Professeur',
                'disabled' => true,
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom du Professeur',
                'disabled' => true,
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('status', HiddenType::class, [
                'data' => 'En cours',
            ])
            ->add('habilitationRequestPdf', FileType::class, [
                'label' => 'طلب التأهيل موجه لرئيس المؤسسة',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5m',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier PDF valide.',
                    ])
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('recruitmentDecisionPdf', FileType::class, [
                'label' => 'قرار التوظيف في إطار أستاذ حاضر',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5m',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier PDF valide.',
                    ])
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('detailedCvPdf', FileType::class, [
                'label' => 'سيرة ذاتية مفصلة',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5m',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier PDF valide.',
                    ])
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('researchSummaryPdf', FileType::class, [
                'label' => 'ملخص أشغال البحث والتأطير',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5m',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier PDF valide.',
                    ])
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('publicationProofPdf', FileType::class, [
                'label' => 'الوثائق الأساسية لإثبات النشر والتأطير',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5m',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier PDF valide.',
                    ])
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('juryMembers', CollectionType::class, [
                'entry_type' => JuryMemberType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
                'attr' => ['class' => 'jury-members-collection'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SoutenanceHabilitation::class,
        ]);
    }
}