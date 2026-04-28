<?php

namespace App\Form;

use App\Entity\Filiere;
use App\Entity\FiliereSalleAssignment;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\ORM\EntityManagerInterface;

class FiliereSalleAssignmentType extends AbstractType
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('filiere', EntityType::class, [
                'class' => Filiere::class,
                'choice_label' => 'nomFiliere',
                'placeholder' => 'Sélectionnez une filière',
                'attr' => ['class' => 'form-control'],
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez sélectionner une filière.'
                    ])
                ],
                'error_bubbling' => false,
                'invalid_message' => 'Veuillez sélectionner une filière.',
            ])
            ->add('dateDebut', DateType::class, [
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
                'attr' => [
                    'class' => 'form-control date-debut-input',
                    'readonly' => true,
                    'placeholder' => 'jj/mm/aaaa',
                ],
                'required' => false,
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez sélectionner une date de début.'
                    ])
                ],
                'empty_data' => null,
                'error_bubbling' => false,
                'invalid_message' => 'Veuillez sélectionner une date de début.',
            ])
            ->add('dateFin', DateType::class, [
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
                'attr' => [
                    'class' => 'form-control date-fin-input',
                    'readonly' => true,
                    'placeholder' => 'jj/mm/aaaa',
                ],
                'required' => false,
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez sélectionner une date de fin.'
                    ])
                ],
                'empty_data' => null,
                'error_bubbling' => false,
                'invalid_message' => 'Veuillez sélectionner une date de fin.',
            ]);

        $builder->addEventListener(FormEvents::PRE_SET_DATA, [$this, 'onPreSetData']);
        $builder->addEventListener(FormEvents::PRE_SUBMIT, [$this, 'onPreSubmit']);
        $builder->addEventListener(FormEvents::SUBMIT, [$this, 'onSubmit']);
    }

    public function onPreSetData(FormEvent $event): void
    {
        $data = $event->getData();
        $form = $event->getForm();
        $options = $form->getConfig()->getOptions();
        $currentSalle = isset($options['current_salle']) ? $options['current_salle'] : null;

        $salles = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT DISTINCT salle_name FROM salle ORDER BY salle_name'
        );

        $salleChoices = [];
        foreach ($salles as $salle) {
            $salleChoices[$salle['salle_name']] = $salle['salle_name'];
        }

        $form->add('salle', ChoiceType::class, [
            'choices' => $salleChoices,
            'placeholder' => 'Sélectionnez une salle',
            'attr' => ['class' => 'form-control salle-dropdown'],
            'required' => true,
            'constraints' => [
                new Assert\NotBlank([
                    'message' => 'Veuillez sélectionner une salle.'
                ])
            ],
            'error_bubbling' => false,
            'invalid_message' => 'Veuillez sélectionner une salle.',
            'data' => $currentSalle,
        ]);
    }

    public function onPreSubmit(FormEvent $event): void
    {
        $data = $event->getData();
        $form = $event->getForm();

        $salles = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT DISTINCT salle_name FROM salle ORDER BY salle_name'
        );

        $salleChoices = [];
        foreach ($salles as $salle) {
            $salleChoices[$salle['salle_name']] = $salle['salle_name'];
        }

        $form->add('salle', ChoiceType::class, [
            'choices' => $salleChoices,
            'placeholder' => 'Sélectionnez une salle',
            'attr' => ['class' => 'form-control salle-dropdown'],
            'required' => true,
            'constraints' => [
                new Assert\NotBlank([
                    'message' => 'Veuillez sélectionner une salle.'
                ])
            ],
            'error_bubbling' => false,
            'invalid_message' => 'Veuillez sélectionner une salle.',
        ]);
    }

    public function onSubmit(FormEvent $event): void
    {
        $data = $event->getData();
        $form = $event->getForm();

        if (!$data) {
            return;
        }

        if (!$data->getFiliere() || !$data->getSalle() || 
            !$data->getDateDebut() || !$data->getDateFin()) {
            $event->setData(null);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FiliereSalleAssignment::class,
            'current_salle' => null,
        ]);

        $resolver->setAllowedTypes('current_salle', ['string', 'null']);
    }
}