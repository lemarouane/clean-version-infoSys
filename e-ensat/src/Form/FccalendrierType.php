<?php

namespace App\Form;

use App\Entity\Fccalendrier;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use App\Entity\FiliereFc;
use App\Entity\ProgrammeEmploi;
use Doctrine\ORM\EntityRepository;

class FccalendrierType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
           // ->add('formation')


         /*    ->add('filierefc',EntityType::class, array('label' => 'formation_fc',
            'class' => FiliereFc::class,
            'placeholder' => '------------',
            'choice_label' => function ($fil) {
                    return $fil->getCodeApo();
                },
            'attr' => array(
              'class' => 'form-select',
            ),
            'label_attr' => array(
              'class' =>'form-label'
            )))


 */



 

            ->add('filierefc' , EntityType::class, array(
                'class' => FiliereFc::class,
                'placeholder' => '------------',
                'choice_label' => function ($filierefc) {
                    return $filierefc->getCodeApo() .' '. $filierefc->getCodeVersion() .' | '. $filierefc->getNomFiliere() ;
                }))




          /*   ->add('datedebut')
            ->add('datefin') */


            ->add('datedebut',DateTimeType::class, array('widget' => 'single_text' ,  'required' => false , 'label_attr' => [
                'class' => 'form-label',
            ],'html5' => false,  'label'=>'date_debut'))
            ->add('datefin', DateTimeType::class, array('widget' => 'single_text' ,  'required' => false , 'label_attr' => [
                'class' => 'form-label',
            ],'html5' => false ,  'label'=>'date_fin' ))
           // ->add('personnel')




           ->add('programmeemploifc',EntityType::class, array('label' => 'programmeemploifc',
           'class' => ProgrammeEmploi::class,
           'placeholder' => '------------',
           'label_attr' => [
            'class' => 'form-label',
           ],
    
           'query_builder' => function (EntityRepository $er) use($options){
          
          
                if($options['label_format']=="FINANCE"){
                    $prog_fc = $er->createQueryBuilder('p')
                    ->addSelect('p')
                    ->andwhere('p.annee = :annee')
                    ->setParameter('annee',$options['label']);
                }else{
                    $prog_fc = $er->createQueryBuilder('p')
                    ->addSelect('p')
                    ->andwhere('p.annee = :annee')
                    ->andwhere('p.personne = :personne')
                    ->setParameter('annee',$options['label'])
                    ->setParameter('personne',$options['trim']);
                }
                    
                return $prog_fc;
               },

           'choice_label' => function ($prog_fc) {
             return "N° ".$prog_fc->getId() ." ". $prog_fc->getIntitule() . " - " . $prog_fc->getMontant() . " DH";
         },
             'attr' => array(
               'class' => 'form-control', 
             ),
             'label_attr' => array(
               'class' =>'control-label'
             ),
             'row_attr' => [
               
             ],


       ))






        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Fccalendrier::class,
        ]);
    }
}
