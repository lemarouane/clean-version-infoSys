<?php

namespace App\Controller;

use App\Entity\Fccalendrier;
use App\Form\FccalendrierType;
use App\Repository\FccalendrierRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security as secure;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;

use App\Entity\Conge;
use App\Entity\OrdreMission ;
use App\Entity\Autorisation;
use App\Entity\FicheHeure;
use App\Entity\Personnel;
use App\Entity\FiliereFcResponsable;
use App\Entity\ProgrammeEmploi;
use App\Entity\Fcindemnite;
use App\Entity\Grades;
use App\Entity\Diplome;
use App\Entity\FiliereFc;

use Knp\Bundle\SnappyBundle\Snappy\Response\PdfResponse;
use Knp\Snappy\Pdf;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpFoundation\JsonResponse;



class FccalendrierController extends AbstractController
{


    /**
     *
     * @Security(" is_granted('ROLE_ADMIN') or is_granted('ROLE_FONC') or is_granted('ROLE_PROF') ")
     */
    #[Route('/fccalendrier_{id}_edit', name: 'app_fccalendrier_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Fccalendrier $fccalendrier, secure $security , FccalendrierRepository $fccalendrierRepository): Response
    {
        
          //  $form = $this->createForm(FccalendrierType::class, $fccalendrier);
          $em = $this->getDoctrine()->getManager();
          $annee_exerc = $fccalendrier->getProgrammeemploifc()->getAnnee() ;
          $id =  $fccalendrier->getId();
          $is_finance = false ;

          $personnel = $em->getRepository(Personnel::class)->findOneBy(array('id'=>$id));
          
          $usr = $security->getUser();
          $filiere_fc = null;
  
          $personnel_saisi = $em->getRepository(Personnel::class)->findOneBy(array('idUser'=>$usr->getId()));
          if($personnel_saisi)
          {
               if( $personnel_saisi->getTypePersonnelId()->getId()==1 || $personnel_saisi->getTypePersonnelId()->getId()==3 )
              {
                  $filiere_fc = $em->getRepository(FiliereFcResponsable::class)->findOneBy(array('responsable'=>$personnel_saisi->getId() ,'annee'=>$annee_exerc ));
                  //dd($filiere_fc);
  
                  if(!$filiere_fc){
                      $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
                      return $this->redirectToRoute('app_dashboard', [], Response::HTTP_SEE_OTHER);
                  }
              }else{
  
                  $usr_role = $usr->getRoles();
  
                  if(!in_array("ROLE_FINANCE_CALENDRIER",$usr_role) && !in_array("ROLE_ADMIN",$usr_role) && !in_array("ROLE_FINANCE",$usr_role)){
                      $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
                      return $this->redirectToRoute('app_dashboard', [], Response::HTTP_SEE_OTHER);
                  }else{
                      $is_finance = true;
                  }
  
              } 
  
                                  
          }

            if($is_finance){
                $form = $this->createForm(FccalendrierType::class, $fccalendrier , array('label'=>$annee_exerc , 'trim'=>$personnel_saisi->getId() , 'label_format'=>"FINANCE" ));
            
            }else{
                $form = $this->createForm(FccalendrierType::class, $fccalendrier , array('label'=>$annee_exerc , 'trim'=>$personnel_saisi->getId() , 'label_format'=>"" ));
            
            }
            

            $form->handleRequest($request);

      
            $id = $fccalendrier->getPersonnel()->getId();


            $usr = $security->getUser();
            $filiere_fc = null;
    
            $personnel_saisi = $em->getRepository(Personnel::class)->findOneBy(array('idUser'=>$usr->getId()));
    
            if($personnel_saisi)
            {
                if( $personnel_saisi->getTypePersonnelId()->getId()==1 || $personnel_saisi->getTypePersonnelId()->getId()==3 )
                {
                    $filiere_fc = $em->getRepository(FiliereFcResponsable::class)->findOneBy(array('responsable'=>$personnel_saisi->getId() ,'annee'=>Date("Y") ));
    
                    if(!$filiere_fc){
                        $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
                        return $this->redirectToRoute('app_dashboard', [], Response::HTTP_SEE_OTHER);
                    }
                }else{
    
                    $usr_role = $usr->getRoles();
    
                    if(!in_array("ROLE_FINANCE_CALENDRIER",$usr_role) && !in_array("ROLE_ADMIN",$usr_role) && !in_array("ROLE_FINANCE",$usr_role)){
                        $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
                        return $this->redirectToRoute('app_dashboard', [], Response::HTTP_SEE_OTHER);
                    }
    
                }
    
                                    
            }



        
     
            if ($form->isSubmitted() ) {

                $em = $this->getDoctrine()->getManager();
                $om = $em->getRepository(OrdreMission::class)->findBy(array('personnel'=>$fccalendrier->getPersonnel()->getId() , 'statut'=>'1'));
                $auto = $em->getRepository(Autorisation::class)->findBy(array('personnel'=>$fccalendrier->getPersonnel()->getId() , 'statut'=>'1'));
                $conge = $em->getRepository(Conge::class)->findBy(array('personnel'=>$fccalendrier->getPersonnel()->getId() , 'statut'=>'1')) ;
                $fh = $em->getRepository(FicheHeure::class)->findBy(array('personnel'=>$fccalendrier->getPersonnel()->getId() , 'statut'=>'1')) ;
                $ffc = $em->getRepository(Fccalendrier::class)->findFFCexept($fccalendrier->getPersonnel()->getId(),$fccalendrier->getId() ) ;

                if($filiere_fc){
                    $fccalendrier->setFiliereFc($filiere_fc->getFiliereFc());
                }

                if($this->overlapping_conge_test($fccalendrier,$conge))
                {
                    $this->get('session')->getFlashBag()->add('danger', "MOD_INTERVAL_OCCUPE_CAL_EDIT");
                    return $this->redirectToRoute('calendrier_fc', array('id' => $id , "annee_exerc"=>$annee_exerc ));
                }
    
                if($this->overlapping_om_test($fccalendrier,$om))
                {
                    $this->get('session')->getFlashBag()->add('danger', "MOD_INTERVAL_OCCUPE_CAL_EDIT");
                    return $this->redirectToRoute('calendrier_fc', array('id' => $id , "annee_exerc"=>$annee_exerc ));
                }
    
                if($this->overlapping_auto_test($fccalendrier,$auto))
                {
                    $this->get('session')->getFlashBag()->add('danger', "MOD_INTERVAL_OCCUPE_CAL_EDIT");
                    return $this->redirectToRoute('calendrier_fc', array('id' => $id , "annee_exerc"=>$annee_exerc ));
                }
    
                if($this->overlapping_fh_test($fccalendrier,$fh))
                {
                    $this->get('session')->getFlashBag()->add('danger', "MOD_INTERVAL_OCCUPE_CAL_EDIT");
                    return $this->redirectToRoute('calendrier_fc', array('id' => $id , "annee_exerc"=>$annee_exerc ));
                }

                if($this->overlapping_ffc_test($fccalendrier,$ffc))
                {
                    $this->get('session')->getFlashBag()->add('danger', "MOD_INTERVAL_OCCUPE_CAL_EDIT");
                    return $this->redirectToRoute('calendrier_fc', array('id' => $id , "annee_exerc"=>$annee_exerc ));
                }
    

                $fccalendrierRepository->save($fccalendrier, true);


                $this->get('session')->getFlashBag()->add('success', "MOD_SUCCESS");
                return $this->redirectToRoute('calendrier_fc', array('id' => $id , "annee_exerc"=>$annee_exerc ));
            }
            
    
            return $this->renderForm('ScolariteFC/edit-calendrier.html.twig', [
     
                'form' => $form,
                'filiere_fc' => $filiere_fc
   
            ]);


       
     
    }





    /**
     *
     * @Security(" is_granted('ROLE_ADMIN') or is_granted('ROLE_FONC') or is_granted('ROLE_PROF') ")
     */
    #[Route('/fccalendrier_{id}_{_token}', name: 'app_fccalendrier_delete', methods: ['POST','GET'])]
    public function delete(Request $request, Fccalendrier $fccalendrier, FccalendrierRepository $fccalendrierRepository , $_token): Response
    {   
        $em = $this->getDoctrine()->getManager();
        $id = $fccalendrier->getPersonnel()->getId();

        $calendrier_new = new Fccalendrier();
		$form = $this->createForm(FccalendrierType::class, $calendrier_new);
		$form->handleRequest($request);

        $annee_exerc = $fccalendrier->getProgrammeemploifc()->getAnnee() ;
      

        if ($this->isCsrfTokenValid('delete'.$fccalendrier->getId(), $_token)) {

           
            $em->flush();
            $fccalendrierRepository->remove($fccalendrier, true);
            $this->get('session')->getFlashBag()->add('success', "MOD_SUCCESS");
        }

        $months=array('Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Aout', 'Septembre', 'Octobre', 'Novembre', 'Décembre');
        $current_month=date('n');
        $current_year=date('Y');
        $current_day=date('d');
        $month=0;
        $events='';


        $first_day_in_month=date('w',mktime(0,0,0,$month,1,$current_year));
        $month_days=date('t',mktime(0,0,0,$month,1,$current_year));

        $calendrier = $em->getRepository(Fccalendrier::class)->findBy(array('personnel'=>$id)) ;


       return $this->redirectToRoute('calendrier_fc', array('id' => $id , 'annee_exerc' =>$annee_exerc ,'months'=>$months,
		'current_month'=>$current_month,
		'current_year'=>$current_year,
		'current_day'=>$current_day,
		'month'=>$month,
		'first_day_in_month'=>$first_day_in_month,
		'month_days'=>$month_days,
		'events'=>$events,
		'cals'=>$calendrier,
		'form'=>$form));
    }








    public function overlapping_om_test(Fccalendrier $fccalendrier , array $om)
	{ 
        if(!$om){
            $overlapped = false ;
           }else{
		$em = $this->getDoctrine()->getManager();
		$overlapped = false ;
		
		foreach ($om as $value){   

			$a1 = $value->getDateDebut();
			$a2 = $value->getDateFin();
		
			$b1 = $fccalendrier->getDateDebut();
			$b2 = $fccalendrier->getDateFin();
			
			if(   ($b1 <= $a2) && ($a1 <= $b2) && ($a2 >= $a1) && ($b2 >= $b1)      ){
				$overlapped = true;
				break;
				}
		 }
        }
		 return $overlapped ;
	}
	
public function overlapping_auto_test(Fccalendrier $fccalendrier , array $auto)
	{ 

        if(!$auto){
            $overlapped = false ;
           }else{
		$em = $this->getDoctrine()->getManager();
		$overlapped = false ;
		
		foreach ($auto as $value){   

			$a1 = $value->getDateSortie();
			$a2 = $value->getDateRentree();
		
			$b1 = $fccalendrier->getDateDebut();
			$b2 = $fccalendrier->getDateFin();
			
			if(   ($b1 <= $a2) && ($a1 <= $b2) && ($a2 >= $a1) && ($b2 >= $b1)      ){
				$overlapped = true;
				break;
				}
		
		 }
        }
		 return $overlapped ;
	}

public function overlapping_fh_test(Fccalendrier $fccalendrier , array $fh)
	{ 

        if(!$fh){
            $overlapped = false ;
           }else{
		$em = $this->getDoctrine()->getManager();
		$overlapped = false ;
		
		foreach ($fh as $value){   

			$a1 = $value->getMoisDebut();
			$a2 = $value->getMoisFin();
		
			$b1 = $fccalendrier->getDateDebut();
			$b2 = $fccalendrier->getDateFin();
			
			if(   ($b1 <= $a2) && ($a1 <= $b2) && ($a2 >= $a1) && ($b2 >= $b1)      ){
				$overlapped = true;
				break;
				}
		
		 } 
        }
		 return $overlapped ;
	}
	
	

public function overlapping_conge_test(Fccalendrier $fccalendrier , array $conge )
{  


    if(!$conge){
        $overlapped = false ;
       }else{

$em = $this->getDoctrine()->getManager();
$overlapped = false ;


 foreach ($conge as $value){   

	$a1 = $value->getDateDebut();
	$a2 = $value->getDateReprise();

	$b1 = $fccalendrier->getDateDebut();
	$b2 = $fccalendrier->getDateFin();
	
	if(   ($b1 <= $a2) && ($a1 <= $b2) && ($a2 >= $a1) && ($b2 >= $b1)      ){
        $overlapped = true;
		break;
        }

 } 
       }
return $overlapped ;
}




public function overlapping_ffc_test(Fccalendrier $fccalendrier , array $ffc )
{  
   if(!$ffc){
    $overlapped = false ;
   }else{


    $em = $this->getDoctrine()->getManager();
    $overlapped = false ;
  //  dd($fccalendrier->getDatedebut());
 
     foreach ($ffc as $value){   
    
        $a1 = $value->getDatedebut();
        $a2 = $value->getDateFin();
    
        $b1 = $fccalendrier->getDateDebut();
        $b2 = $fccalendrier->getDateFin();
   
        
        if(   ($b1 <= $a2) && ($a1 <= $b2) && ($a2 >= $a1) && ($b2 >= $b1)      ){
        $overlapped = true;
      
		break;
        }
    
     } 
    


   }

return $overlapped ;
}




    
  








  /**
     *
     * @Security(" is_granted('ROLE_ADMIN') or is_granted('ROLE_FONC') or is_granted('ROLE_PROF') ")
     */
    #[Route('/calendrierPdf_{id}/{annee_exerc}', name: 'calendrierPdf', methods: ['GET', 'POST'])]
    public function cal_pdf(Pdf $knpSnappyPdf , Request $request   , KernelInterface $appKernel , $id , $annee_exerc)
    { 


        $em = $this->getDoctrine()->getManager();
        $calendrier = $em->getRepository(Fccalendrier::class)->findBy(array('personnel'=>$id)) ;
        $personnel = $em->getRepository(Personnel::class)->findOneBy(array('id'=>$id));
        $filename = 'Calendrier F.C. '.$annee_exerc. " - " .$personnel->getNom()." ".$personnel->getPrenom() .'.pdf';
    
        $om = null;
        $auto = null;
        $conge = null ;
        $fh = null;
        $ffc = null;

    




        $om = $em->getRepository(OrdreMission::class)->findBy(array('personnel'=>$id , 'statut'=>'1'));
        $auto = $em->getRepository(Autorisation::class)->findBy(array('personnel'=>$id, 'statut'=>'1'));
        $conge = $em->getRepository(Conge::class)->findBy(array('personnel'=>$id, 'statut'=>'1')) ;
        $fh = $em->getRepository(FicheHeure::class)->findBy(array('personnel'=>$id, 'statut'=>'1')) ;
        $ffc = $em->getRepository(Fccalendrier::class)->findBy(array('personnel'=>$id)) ;


    $months=array('Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Aout', 'Septembre', 'Octobre', 'Novembre', 'Décembre');
    $current_month=date('n');
    $current_year=$annee_exerc;
    $current_day=date('d');
    $month=0;
    $events='';

    $first_day_in_month=date('w',mktime(0,0,0,$month,1,$current_year));
    $month_days=date('t',mktime(0,0,0,$month,1,$current_year));


        $html = $this->renderView('scolariteFC/cal_pdf.html.twig', [
                'months'=>$months,
				'current_month'=>$current_month,
				'current_year'=>$current_year,
				'current_day'=>$current_day,
				'month'=>$month,
				'first_day_in_month'=>$first_day_in_month,
				'month_days'=>$month_days,
				'events'=>$events,
				'cals'=>$calendrier,
				'om' => $om,
				'auto' => $auto,
				'conge' => $conge ,
				'fh' => $fh,
				'personnel' => $personnel,

          ]);
      
      /*  
        $dir = $this->getParameter('webroot_doc'). $ficheheure->getPersonnel()->GetNom().'_'.$ficheheure->getPersonnel()->GetPrenom().'/Fiche_Heure/' ;
          if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
          }
    
          if (!file_exists($dir.$filename)) {
            $knpSnappyPdf->generateFromHtml($html,$dir.$filename);
          }else{
            unlink($dir.$filename);
            $knpSnappyPdf->generateFromHtml($html,$dir.$filename);
          } */
    
        return new PdfResponse(
            $knpSnappyPdf->getOutputFromHtml($html),
            $filename ,
        );
    }




 /**
     *
     * @Security(" is_granted('ROLE_ADMIN') or is_granted('ROLE_FONC') or is_granted('ROLE_PROF')  or is_granted('ROLE_FINANCE')")
     */
    #[Route('/indemnitePdf/{id}/{annee}', name: 'indemnitePdf', methods: ['GET', 'POST'])]
    public function indemnitePdf(Pdf $knpSnappyPdf , Request $request   , KernelInterface $appKernel , $id  , $annee)
    { 
        
         $em = $this->getDoctrine()->getManager();
         $string_ids = "0";

        $personnel = $em->getRepository(Personnel::class)->findOneBy(array('id'=>$id));

        $filename = 'Indemnite F.C. '.$annee. " - " .$personnel->getNom()." ".$personnel->getPrenom().'.pdf';

        $calendrier =  $em->getRepository(Fccalendrier::class)->find_fc_by_annee($annee,$id) ;

      //  $pe =  $em->getRepository(ProgrammeEmploi::class)->findBy(array('personne'=>$id_saisi ,'annee'=> $annee)) ;

       
            $pe_id_array = [];

            foreach ($calendrier as $key => $value) {
                array_push($pe_id_array,$value->getProgrammeemploifc()->getId());
            }

            if(!empty($pe_id_array)){
                $string_ids =  implode(",",$pe_id_array) ;
            }
            

            $pe =  $em->getRepository(ProgrammeEmploi::class)->progs_du_calendrier_in($string_ids);

        
    

        $grade = $em->getRepository(Personnel::class)->findOneBy(array('id'=>$id))->getGradeId();
        $diplome = $em->getRepository(Personnel::class)->findOneBy(array('id'=>$id))->getDiplomeId();

        if($grade){

            $id_indemnite =  $em->getRepository(Grades::class)->findOneBy(array('id'=>$grade ))->getIndemnite()->getId();
            $indeminite =  $em->getRepository(Fcindemnite::class)->findOneBy(array('id'=>$id_indemnite))->getIndemnitebrute();
            $ir =  $em->getRepository(Fcindemnite::class)->findOneBy(array('id'=>$id_indemnite))->getIr();

        }else{

            $id_indemnite =  $em->getRepository(Diplome::class)->findOneBy(array('id'=>$diplome))->getIndemnite()->getId();
            $indeminite =  $em->getRepository(Fcindemnite::class)->findOneBy(array('id'=>$id_indemnite))->getIndemnitebrute();
            $ir =  $em->getRepository(Fcindemnite::class)->findOneBy(array('id'=>$id_indemnite))->getIr();
        }

    




        $html = $this->renderView('document/indemnite_pdf.html.twig', [
            'annee'=>$annee,
            'pe'=>$pe,
            'calendrier' => $calendrier,
            'indeminite' =>$indeminite,
            'ir' =>$ir
      ]);
  

    /*   $dir = $this->getParameter('webroot_doc'). $personnel->GetNom().'_'.$personnel->GetPrenom().'/Calendrier_FC/' ;
      if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
      }

       $knpSnappyPdf->generateFromHtml($html,$dir.$filename);  */

        return new PdfResponse(
            $knpSnappyPdf->getOutputFromHtml($html),
            $filename ,
        ); 
       
    }



    #[Route('/get_programe_of_fc', name: 'get_programe_of_fc', methods: ['GET', 'POST'])]
    public function get_programe_of_fc(Request $request )
    {
        // Get Entity manager and repository
        $em = $this->getDoctrine()->getManager();
        $progRepository = $em->getRepository(ProgrammeEmploi::class);
        $FiliereFcRepository = $em->getRepository(FiliereFc::class);
        $fc_code = $FiliereFcRepository->findOneBy(array('id'=>$request->query->get("fcid")))->getCodeApo() ;
        $annee_pe = $request->query->get("annee_pe") ;

        $prog = $progRepository->createQueryBuilder("p")
        ->Andwhere("p.codeapofc = :fcid")
        ->Andwhere("p.annee = :annee_pe")

        ->setParameter("fcid", $fc_code )
        ->setParameter("annee_pe", $annee_pe )

      
     
            ->getQuery()
            ->getResult();
        
        
        $responseArray = array();
        foreach($prog as $prog){
            $responseArray[] = array(
                "id" => $prog->getId(),
                "intitule" => $prog->getIntitule(),
                "montant" => $prog->getMontant(),
            );
        }


        return new JsonResponse($responseArray);

        
    }

  


}
