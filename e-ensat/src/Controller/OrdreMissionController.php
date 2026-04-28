<?php

namespace App\Controller;

use App\Entity\OrdreMission;
use App\Entity\Engagement;

use App\Entity\Personnel;
use App\Entity\Utilisateurs;
use App\Form\OrdreMissionType;
use App\Form\EngagementType;
use App\Twig\ConfigExtension;
use App\Entity\Config;
use App\Repository\OrdreMissionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\FileUploader;
use App\Entity\HistoDemandes;
use App\Repository\HistoDemandesRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Security\Core\Security as secure;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Knp\Bundle\SnappyBundle\Snappy\Response\PdfResponse;
use Knp\Snappy\Pdf;
use PhpParser\Node\Expr\Cast\Object_;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Service\InternetTest;

use App\Repository\PersonnelRepository;
use DateTime;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use NumberToWords\NumberToWords;
use App\Entity\Avancement;
use App\Entity\Grades;
use App\Entity\Echelon;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use App\Repository\AvancementRepository;


class OrdreMissionController extends AbstractController
{
   /**
     *
     * @Security("is_granted('ROLE_CHEF_SERV')  or is_granted('ROLE_CHEF_DEP') or is_granted('ROLE_CHEF_STRUCT') or is_granted('ROLE_RH') or is_granted('ROLE_SG') or is_granted('ROLE_DIR') or is_granted('ROLE_DIR_ADJ')")
     */
    #[Route('/ordre_mission', name: 'app_ordre_mission_index', methods: ['GET','POST'])]
    public function index(OrdreMissionRepository $ordreMissionRepository , secure $security ): Response
    {
        $em = $this->getDoctrine()->getManager();
        $validateur_codes = $security->getUser()->getCodes();
        $validateur_roles = $security->getUser()->getRoles() ;
        
        $ordre_missions1=null;
        $ordre_missions2=null;
        $ordre_missions3=null;
        $ordre_missions4=null;
        $ordre_missions5=null;
        if( in_array("ROLE_DIR_ADJ",$validateur_roles) || in_array("ROLE_CHEF_SERV",$validateur_roles) || in_array("ROLE_SG",$validateur_roles)  || in_array("ROLE_RH",$validateur_roles ) ){
            $ordre_missions1=$em->getRepository(OrdreMission::class)->searchDemandesByService($validateur_codes,$validateur_roles);
        }
       
        if( in_array("ROLE_CHEF_DEP",$validateur_roles) ){
            $ordre_missions2=$em->getRepository(OrdreMission::class)->searchDemandesByDep($validateur_codes,$validateur_roles);
        }
       
        if( in_array("ROLE_CHEF_STRUCT",$validateur_roles) ){
            $ordre_missions3=$em->getRepository(OrdreMission::class)->searchDemandesByLab($validateur_codes,$validateur_roles);
        }
        if( in_array("ROLE_DIR",$validateur_roles) ){
            $ordre_missions4=$em->getRepository(OrdreMission::class)->findby(array('statut' => -1 ,'niveau'=>'ROLE_DIR'));
        }
        if( in_array("ROLE_ADMIN",$validateur_roles) ){
            $ordre_missions5=$em->getRepository(OrdreMission::class)->findby(array('statut' => -1));
        }
      
        $ordre_missions = (array) array_merge((array) $ordre_missions1,(array) $ordre_missions2,(array) $ordre_missions3,(array) $ordre_missions4,(array) $ordre_missions5);
        

        return $this->render('ordre_mission/table-datatable-ordremission.html.twig',  [
            'ordre_missions' => $ordre_missions,
            'lien'=>$this->getParameter('webroot_doc'),
        ]);
    }
 


 /**
     *
     * @Security("is_granted('ROLE_RH')")
     */
    #[Route('/histo_om', name: 'histo_om', methods: ['GET','POST'])]
    public function histo_om(OrdreMissionRepository $ordreMissionRepository , secure $security ): Response
    {
       
        $ordre_missions = $ordreMissionRepository->findBy(array('statut' => array(1, 2)));
    
        return $this->render('histo_demandes/table-datatable-histo_om.html.twig',  [
            'oms' => $ordre_missions,
        ]);
    }
 



   /**
     *
     * @Security("is_granted('ROLE_CHEF_SERV') or is_granted('ROLE_RH') or is_granted('ROLE_CHEF_DEP') or is_granted('ROLE_CHEF_STRUCT') or is_granted('ROLE_SG') or is_granted('ROLE_DIR') or is_granted('ROLE_DIR_ADJ')") 
     */
    #[Route('/ordre_missionVAL_{id}', name: 'ordre_missionVAL', methods: ['GET','POST'])]
    public function validation(Request $request  ,secure $security , HistoDemandesRepository $HistoDemandesRepository , OrdreMission $ordre_mission, OrdreMissionRepository $ordreMissionRepository , $id , MailerInterface $mailer  , InternetTest $int): Response
    {
        $searchParam = $request->get('searchParam');
        $destinataire = null;
        $em = $this->getDoctrine()->getManager();

        if( in_array("ROLE_RH",$security->getUser()->getRoles()) ){

            if($searchParam['statut']=="1"){
                $ordre_mission->setStatut("1");
            }else{
                $ordre_mission->setStatut("2");
                $ordre_mission->setMotif($searchParam['motifRefu']);
            }
           

            $subject = "Demande d'Ordre de Mission";
            $html = $this->renderView('ordre_mission/email-ordre-mission.html.twig',['om'  => $ordre_mission]); 
            $email = (new TemplatedEmail())
            ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
            ->to($ordre_mission->getPersonnel()->getIdUser()->getEmail())
            ->subject($subject)
            ->html($html)
            ;
            try {
                if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
            } catch (TransportExceptionInterface $e) {
        
            } 




        }else{
          
                $var= $ordre_mission->getNiveau();
                if( in_array("ROLE_CHEF_DEP",$security->getUser()->getRoles()) ){
                if($searchParam['statut']=="1"){
    
                    if($ordre_mission->getTypeMission()=="R"){
                        $ordre_mission->setNiveau("ROLE_CHEF_STRUCT");
                        $ordre_mission->setStatut("-1");

                        $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleStruct($ordre_mission->getPersonnel()->getStructureRech()->getId(),'ROLE_CHEF_STRUCT') ;

                        $subject = "Traitement d'Ordre de Mission";
                        $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordre_mission ,'destinataire' => $destinataire]); 
                        $email = (new TemplatedEmail())
                        ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                        ->to($destinataire['email'])
                        ->subject($subject)
                        ->html($html)
                        ;
                        try {
                            if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                        } catch (TransportExceptionInterface $e) {
                        } 
                  


                    }else{
                        $ordre_mission->setNiveau("ROLE_DIR_ADJ");
                        $ordre_mission->setStatut("-1");


                        $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDirAdj('DIR_1','ROLE_DIR_ADJ') ;
                        $subject = "Traitement d'Ordre de Mission";
                        $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordre_mission ,'destinataire' => $destinataire]); 
                        $email = (new TemplatedEmail())
                        ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                        ->to($destinataire['email'])
                        ->subject($subject)
                        ->html($html)
                        ;
                        try {
                            if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                        } catch (TransportExceptionInterface $e) {
                        } 


                    }
                }else{
                    $ordre_mission->setStatut("2");
                    $ordre_mission->setMotif($searchParam['motifRefu']);
                }
              }
    
                if( in_array("ROLE_CHEF_STRUCT",$security->getUser()->getRoles()) ){
                    if($searchParam['statut']=="1"){
                            $ordre_mission->setNiveau("ROLE_DIR_ADJ");
                            $ordre_mission->setStatut("-1");   

                            $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDirAdj('DIR_1','ROLE_DIR_ADJ') ;
                            $subject = "Traitement d'Ordre de Mission";
                            $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordre_mission ,'destinataire' => $destinataire]); 
                            $email = (new TemplatedEmail())
                            ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                            ->to($destinataire['email'])
                            ->subject($subject)
                            ->html($html)
                            ;
                            try {
                                if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                            } catch (TransportExceptionInterface $e) {
                            } 
                     

                    }else{
                        $ordre_mission->setStatut("2");
                        $ordre_mission->setMotif($searchParam['motifRefu']);
                    }
                       
                }
    
                if( (in_array("ROLE_DIR_ADJ",$security->getUser()->getRoles()) && $var == "ROLE_DIR_ADJ" ) || in_array("ROLE_SG",$security->getUser()->getRoles()) || in_array("ROLE_DIR",$security->getUser()->getRoles()) ){
                    if($searchParam['statut']=="1"){
                            $ordre_mission->setNiveau("ROLE_RH");
                            $ordre_mission->setStatut("-1");   


                            $destinataire =$em->getRepository(Utilisateurs::class)->findByRole('ROLE_RH') ;
                            $subject = "Traitement Ordre de Mission";
                            $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordre_mission ,'destinataire' => $destinataire]); 
                            $email = (new TemplatedEmail())
                            ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                            ->to($destinataire['email'])
                            ->subject($subject)
                            ->html($html)
                                      ;
                             try {
                              if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                             } catch (TransportExceptionInterface $e) {
                              } 

                    }else{
                        $ordre_mission->setStatut("2");
                        $ordre_mission->setMotif($searchParam['motifRefu']);
                    }
                       
                }

             

                if( in_array("ROLE_CHEF_SERV",$security->getUser()->getRoles()) ){
           
                    if($searchParam['statut']=="1"){
                            $ordre_mission->setNiveau("ROLE_RH");
                            $ordre_mission->setStatut("-1");   

                            $destinataire =$em->getRepository(Utilisateurs::class)->findByRole('ROLE_RH') ;
                            $subject = "Traitement Ordre de Mission";
                            $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordre_mission ,'destinataire' => $destinataire]); 
                            $email = (new TemplatedEmail())
                            ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                            ->to($destinataire['email'])
                            ->subject($subject)
                            ->html($html)
                                      ;
                             try {
                              if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                             } catch (TransportExceptionInterface $e) {
                              } 
                     


                    }else{
                        $ordre_mission->setStatut("2");
                        $ordre_mission->setMotif($searchParam['motifRefu']);
                    }

                   
                }




        }

        $HistoDemandes = new HistoDemandes();
        $HistoDemandes->setTypeDemande('ordre de mission') ; 
        $HistoDemandes->setDateValidation(new \DateTime()) ;
        $HistoDemandes->setValidateur($security->getUser()->getPersonnel()) ;
        $HistoDemandes->setStatut($ordre_mission->getStatut()) ;
        $HistoDemandes->setNiveau($ordre_mission->getNiveau()) ;
        $HistoDemandes->setDemandeur($ordre_mission->getPersonnel()) ;
        $HistoDemandes->setDateEnvoie($ordre_mission->getDateEnvoie()) ;
        $date_reprise = $ordre_mission->getDateFin();
        $HistoDemandes->setDateReprise($date_reprise->modify('+1 day'));
        $HistoDemandes->setIdDemande($ordre_mission->getId()) ;

        $HistoDemandesRepository->save($HistoDemandes, true);
        $ordreMissionRepository->save($ordre_mission, true);

        return new RedirectResponse($this->generateUrl('app_ordre_mission_index'));
    }





    /**
     *
     * @Security("is_granted('ROLE_PROF') or is_granted('ROLE_FONC')")
     */
    #[Route('/ordre_mission_new', name: 'app_ordre_mission_new', methods: ['GET', 'POST'])]
    public function new(Request $request, OrdreMissionRepository $ordreMissionRepository , secure $security  ,HistoDemandesRepository $HistoDemandesRepository, MailerInterface $mailer  , InternetTest $int): Response
    {

        $ordreMission = new OrdreMission();
        $destinataire = null;

        $form = $this->createForm(OrdreMissionType::class, $ordreMission);
        $form->handleRequest($request);

        $em = $this->getDoctrine()->getManager();
        $ordreMissions=$em->getRepository(OrdreMission::class)->findBy(["personnel"=>$security->getUser()->getPersonnel()->getId()]);
        $ordreMission->setPersonnel($security->getUser()->getPersonnel());


        if ($form->isSubmitted() && $form->isValid())
         {



            $ordreMission->setBloque(0);
            $ordreMission->setDateEnvoie(new \DateTime());
            $ordreMission->setStatut("-1");


            if( in_array("ROLE_PROF",$security->getUser()->getRoles()) && $ordreMission->getPersonnel()->getDepartementId()==null){
                $this->get('session')->getFlashBag()->add('danger', "MOD_NON_ATACHEE_DEP");
                return $this->redirectToRoute('app_ordre_mission_new', [], Response::HTTP_SEE_OTHER);
            }

            if( in_array("ROLE_PROF",$security->getUser()->getRoles()) && $ordreMission->getPersonnel()->getStructureRech()==null &&  $ordreMission->getTypeMission()=="R"){

                $this->get('session')->getFlashBag()->add('danger', "MOD_NON_ATACHEE_STR");
                return $this->redirectToRoute('app_ordre_mission_new', [], Response::HTTP_SEE_OTHER);
               
            }










            if( in_array("ROLE_FONC",$security->getUser()->getRoles()) && !in_array("ROLE_CHEF_SERV",$security->getUser()->getRoles()) && !in_array("ROLE_SG",$security->getUser()->getRoles())){
                $ordreMission->setNiveau("ROLE_CHEF_SERV");

                $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleServ('SER_'.$ordreMission->getPersonnel()->getServiceAffectationId()->getId(),'ROLE_CHEF_SERV') ;


                if($destinataire==null || $destinataire=='' )
                {
                    $role_superieur = $security->getUser()->getPersonnel()->getServiceAffectationId()->getRoleSuperieur() ;
                    $ordreMission->setNiveau($role_superieur);
            

                if($role_superieur=='ROLE_SG'){
                    $destinataire =$em->getRepository(Utilisateurs::class)->findByRole('ROLE_SG') ;
                                      }

                if($role_superieur=='ROLE_DIR_ADJ'){
                     $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDirAdj('DIR_'.$ordreMission->getPersonnel()->getServiceAffectationId()->getCodes(),'ROLE_DIR_ADJ') ;
                                     }    
                                     
                if($role_superieur=='ROLE_DIR'){
                    $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDir() ;
                                                        }    
                }    





                $subject = "Traitement d'Ordre de Mission";
                $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordreMission ,'destinataire' => $destinataire]); 
                $email = (new TemplatedEmail())
                ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                ->to($destinataire['email'])
                ->subject($subject)
                ->html($html)
                ;
                try {
                    if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                } catch (TransportExceptionInterface $e) {
                } 
         



            }

            if( ( in_array("ROLE_PROF",$security->getUser()->getRoles()) && !in_array("ROLE_DIR_ADJ",$security->getUser()->getRoles()) && !in_array("ROLE_DIR",$security->getUser()->getRoles()) ) || ( in_array("ROLE_CHEF_STRUCT",$security->getUser()->getRoles()) && !in_array("ROLE_DIR_ADJ",$security->getUser()->getRoles()) && !in_array("ROLE_DIR",$security->getUser()->getRoles())) ){
                $ordreMission->setNiveau("ROLE_CHEF_DEP");


                $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDep($ordreMission->getPersonnel()->getDepartementId()->getId(),'ROLE_CHEF_DEP') ;
                $subject = "Traitement d'Ordre de Mission";
                $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordreMission ,'destinataire' => $destinataire]); 
                $email = (new TemplatedEmail())
                ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                ->to($destinataire['email'])
                ->subject($subject)
                ->html($html)
                ;
                try {
                    if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                } catch (TransportExceptionInterface $e) {
                } 
         




            }

            if( in_array("ROLE_CHEF_DEP",$security->getUser()->getRoles())){
                if( $ordreMission->getTypeMission()=="R"){
                    $ordreMission->setNiveau("ROLE_CHEF_STRUCT");


                    $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleStruct($ordreMission->getPersonnel()->getStructureRech()->getId(),'ROLE_CHEF_STRUCT') ;

               

                    $subject = "Traitement d'Ordre de Mission";
                    $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordreMission ,'destinataire' => $destinataire]); 
                    $email = (new TemplatedEmail())
                    ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                    ->to($destinataire['email'])
                    ->subject($subject)
                    ->html($html)
                    ;
                    try {
                        if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                    } catch (TransportExceptionInterface $e) {
                    } 
              


                }else{
                    $ordreMission->setNiveau("ROLE_DIR_ADJ");

                    $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDirAdj('DIR_'.$ordreMission->getPersonnel()->getServiceAffectationId()->getCodes(),'ROLE_DIR_ADJ') ;
                    $subject = "Traitement d'Ordre de Mission";
                    $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordreMission ,'destinataire' => $destinataire]); 
                    $email = (new TemplatedEmail())
                    ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                    ->to($destinataire['email'])
                    ->subject($subject)
                    ->html($html)
                    ;
                    try {
                        if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                    } catch (TransportExceptionInterface $e) {
                    } 
             


                }
            }

            if( in_array("ROLE_CHEF_SERV",$security->getUser()->getRoles()) ){
                $role_superieur = $security->getUser()->getPersonnel()->getServiceAffectationId()->getRoleSuperieur() ;
                $ordreMission->setNiveau($role_superieur);


                if($role_superieur=='ROLE_SG'){
                    $destinataire =$em->getRepository(Utilisateurs::class)->findByRole('ROLE_SG') ;
                                      }

              if($role_superieur=='ROLE_DIR_ADJ'){
                    $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDirAdj('DIR_'.$ordreMission->getPersonnel()->getServiceAffectationId()->getCodes(),'ROLE_DIR_ADJ') ;
                                     }             

              if($role_superieur=='ROLE_DIR'){
                    $destinataire =$em->getRepository(Utilisateurs::class)->findByRoleDir() ;
                    }     

                    $subject = "Traitement Ordre de Mission";
                    $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordreMission ,'destinataire' => $destinataire]); 
                    $email = (new TemplatedEmail())
                    ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                    ->to($destinataire['email'])
                    ->subject($subject)
                    ->html($html)
                              ;
                     try {
                      if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                     } catch (TransportExceptionInterface $e) {
                      } 




            }
            if( in_array("ROLE_DIR",$security->getUser()->getRoles()) || in_array("ROLE_DIR_ADJ",$security->getUser()->getRoles()) || in_array("ROLE_SG",$security->getUser()->getRoles()) ){
                $ordreMission->setNiveau("ROLE_RH");


                $destinataire =$em->getRepository(Utilisateurs::class)->findByRole('ROLE_RH') ;
                $subject = "Traitement Ordre de Mission";
                $html = $this->renderView('ordre_mission/email-ordre-mission-notif.html.twig',['om'  => $ordreMission ,'destinataire' => $destinataire]); 
                $email = (new TemplatedEmail())
                ->from(new Address('gcvre@uae.ac.ma', 'E-ENSA Mailer'))
                ->to($destinataire['email'])
                ->subject($subject)
                ->html($html)
                          ;
                 try {
                  if($int->pingGmail() == 'alive'){
                       $mailer->send($email);
                    }
                 } catch (TransportExceptionInterface $e) {
                  } 






            }

          
         

            $invitFile = $form->get('invitFile')->getData();
            if(!empty($invitFile)){

                
                if ( file_exists($this->getParameter('webroot_doc'). $ordreMission->getPersonnel()->GetNom().'_'.$ordreMission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordreMission->getInvitation()) 
                    && $ordreMission->getInvitation()!="" && $ordreMission->getInvitation()!=NULL){
                    unlink($this->getParameter('webroot_doc'). $ordreMission->getPersonnel()->GetNom().'_'.$ordreMission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordreMission->getInvitation());
                }
                
                $fileUploader = new FileUploader($this->getParameter('webroot_doc'). $ordreMission->getPersonnel()->GetNom().'_'.$ordreMission->getPersonnel()->GetPrenom().'/Ordre_mission/');
                $invitName = $fileUploader->upload($invitFile);
         
                $ordreMission->setInvitation($invitName);
            }



            
            $ordreMissionRepository->save($ordreMission, true);

            $HistoDemandes = new HistoDemandes();
            $HistoDemandes->setTypeDemande('ordre de mission') ; 
            $HistoDemandes->setStatut($ordreMission->getStatut()) ;
            $HistoDemandes->setNiveau($ordreMission->getNiveau()) ;
            $HistoDemandes->setDemandeur($ordreMission->getPersonnel()) ;
            $HistoDemandes->setDateEnvoie($ordreMission->getDateEnvoie()) ;
            $date_reprise = $ordreMission->getDateFin();
            $HistoDemandes->setDateReprise($date_reprise->modify('+1 day'));
            $HistoDemandes->setIdDemande($ordreMission->getId()) ;

            $HistoDemandesRepository->save($HistoDemandes, true);
            $this->get('session')->getFlashBag()->add('success', "MOD_SUCCESS");
            $ordreMissions=$em->getRepository(OrdreMission::class)->findBy(["personnel"=>$security->getUser()->getPersonnel()->getId()]);

            return $this->redirectToRoute('app_ordre_mission_new', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('ordre_mission/new-ordre-mission.html.twig', [
            'ordre_mission' => $ordreMission,
            'form' => $form,
            'ordre_missions'=> $ordreMissions,
        ]);
    }




    /**
     *
     * @Security("is_granted('ROLE_USER')")
     */
    #[Route('/ordre_mission_{id}_loop', name: 'app_ordre_mission_loop', methods: ['GET', 'POST'])]
    public function loop(Request $request, OrdreMission $ordreMission, OrdreMissionRepository $ordreMissionRepository , $id): Response
    {
        $em = $this->getDoctrine()->getManager();
        $ordreMission=$em->getRepository(OrdreMission::class)->find($id);
        return $this->renderForm('ordre_mission/ordremission-loop.html.twig',[
            'ordreMission' => $ordreMission,
        ]);


    }





    /**
     *
     * @Security("is_granted('ROLE_USER')")
     */
    #[Route('/ordre_mission_{id}_edit', name: 'app_ordre_mission_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, OrdreMission $ordreMission, secure $security , OrdreMissionRepository $ordreMissionRepository): Response
    {
        if($ordreMission->getStatut()=="-1" && $ordreMission->getPersonnel()->getId() == $security->getUser()->getPersonnel()->getId()){

            $form = $this->createForm(OrdreMissionType::class, $ordreMission);
            $form->handleRequest($request);
            $em = $this->getDoctrine()->getManager();
            $ordreMissions=$em->getRepository(OrdreMission::class)->findBy(["personnel"=>$security->getUser()->getPersonnel()->getId()]);
            if ($form->isSubmitted() && $form->isValid()) {

                if($form['financementMission'][2]->getData()){
                   if($form['valeurProjet']->getData()==NULL) {
                        $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
                        return $this->renderForm('ordre_mission/edit-ordre-mission.html.twig', [
                            'ordre_mission' => $ordreMission,
                            'form' => $form,
                            'ordre_missions'=> $ordreMissions,
                            'id' => $ordreMission->getId(), 
                        ]);
                   }
                }
                if($form['financementMission'][3]->getData()){
                    if($form['valeurAutre']->getData()==NULL) {
                         $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
                         return $this->renderForm('ordre_mission/edit-ordre-mission.html.twig', [
                             'ordre_mission' => $ordreMission,
                             'form' => $form,
                             'ordre_missions'=> $ordreMissions,
                             'id' => $ordreMission->getId(), 
                         ]);
                    }
                 }
              
               
                $invitFile = $form->get('invitFile')->getData();
                if(!empty($invitFile)){
    
                    if ( file_exists($this->getParameter('webroot_doc'). $ordreMission->getPersonnel()->GetNom().'_'.$ordreMission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordreMission->getInvitation()) 
                && $ordreMission->getInvitation()!="" && $ordreMission->getInvitation()!=NULL  ){
                    unlink($this->getParameter('webroot_doc'). $ordreMission->getPersonnel()->GetNom().'_'.$ordreMission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordreMission->getInvitation());
                }
                
                    
                    $fileUploader = new FileUploader($this->getParameter('webroot_doc'). $ordreMission->getPersonnel()->GetNom().'_'.$ordreMission->getPersonnel()->GetPrenom().'/Ordre_mission/');
                    $invitName = $fileUploader->upload($invitFile);
          
                    $ordreMission->setInvitation($invitName);
                }


                if(!$ordreMission->isBloque()){
                    $ordreMissionRepository->save($ordreMission, true);
                    $this->get('session')->getFlashBag()->add('success', "MOD_SUCCESS");
                }else{
                    $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
                }

            }
    
           
    
            return $this->renderForm('ordre_mission/edit-ordre-mission.html.twig', [
                'ordre_mission' => $ordreMission,
                'form' => $form,
                'ordre_missions'=> $ordreMissions,
                'id' => $ordreMission->getId(), 
            ]);


        }else{
            $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
            return $this->redirectToRoute('app_dashboard', [], Response::HTTP_SEE_OTHER);
        }
     
    }

     /**
     *
     * @Security("is_granted('ROLE_USER')")
     */
    #[Route('/ordre_mission_{id}_{_token}', name: 'app_ordre_mission_delete', methods: ['GET','POST'])]
    public function delete(Request $request, OrdreMission $ordreMission, OrdreMissionRepository $ordreMissionRepository,$_token): Response
    {
        if ($this->isCsrfTokenValid('delete'.$ordreMission->getId(), $_token)) {

            $em = $this->getDoctrine()->getManager();
            $histo_auto = $em->getRepository(HistoDemandes::class)->findBy(['id_demande' => strval($ordreMission->getId()),"type_demande"=>"ordre de mission"]);
            foreach ($histo_auto as $auto) {$em->remove($auto);}
            $em->flush();

            $ordreMissionRepository->remove($ordreMission, true);
        }
        $this->get('session')->getFlashBag()->add('success', "MOD_SUCCESS");
        return $this->redirectToRoute('app_ordre_mission_new', [], Response::HTTP_SEE_OTHER);
    }





    #[Route('/ordremissionPdf_date_{id}', name: 'ordremissionPdf_date', methods: ['GET', 'POST'])]
    public function ordremission_date_pdf(Pdf $knpSnappyPdf , Request $request  , Ordremission $ordremission ,OrdreMissionRepository $ordreMissionRepository, KernelInterface $appKernel  , $id )
    { 
        $d_om = $request->get('d_om');

        $c_moy_transp_om = $request->get('c_moy_transp_om');

        if($c_moy_transp_om!='0'){
         $ordremission->setMoyenTransport($c_moy_transp_om) ;
        }
        
   
        $em = $this->getDoctrine()->getManager();
        $param= new ConfigExtension($em);
        $nb_om = $param->app_config('ORDRE_MISSION_INDEX');
        $nb_om++;
      
        if($ordremission->getLien()!=null){
            $filename = $ordremission->getLien();
        }else{
            $filename = 'default.pdf';
        }
  
       
       $dir = $this->getParameter('webroot_doc'). $ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom().'/Ordre_mission/' ;
          if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
          }

          if($ordremission->getPersonnel()->getTypePersonnelId()->getId()==2) {
            $html = $this->renderView('document/ordreMissionAd.html.twig', [
                'ordreMission' => $ordremission,
                'nb_om' => $nb_om, 
                'date_om' => $d_om
            ]);
        }else{
            $html = $this->renderView('document/ordreMissionPr.html.twig', [
                'ordreMission' => $ordremission,
                'nb_om' => $nb_om,
                'date_om' => $d_om
             ]);
       }
       $data['dir'] = "/webroot/docs/".$ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordremission->getLien();
       $data['name'] = "Ordre_mission_".$ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom();

          if (!file_exists($dir.$filename)) {
            $filename = sha1(uniqid(mt_rand(), true)).'.pdf';
            $knpSnappyPdf->generateFromHtml($html,$dir.$filename);
            $ordremission->setLien($filename);
            $ordreMissionRepository->save($ordremission, true);
            $em->getRepository(Config::class)->updateBy('ORDRE_MISSION_INDEX', $nb_om);

         /*    return new PdfResponse(
                $knpSnappyPdf->getOutputFromHtml($html),
                $filename ,
            ); */
            $data['dir'] = "/webroot/docs/".$ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordremission->getLien();

            return new PdfResponse(
                $knpSnappyPdf->getOutputFromHtml($html),
                $filename ,
            );
            //return new JsonResponse($data);

          }else{

          //  header("Content-type:application/pdf");
          //  readfile($dir.$filename);

          
             //unlink($dir.$filename);
             //$knpSnappyPdf->generateFromHtml($html,$dir.$filename);
            //return new JsonResponse($data);
             
          }
          
    
        
    }










    #[Route('/ordremissionPdf_{id}', name: 'ordremissionPdf', methods: ['GET', 'POST'])]
    public function ordremission_pdf(Pdf $knpSnappyPdf , Request $request  , Ordremission $ordremission ,OrdreMissionRepository $ordreMissionRepository, KernelInterface $appKernel)
    { 
        $em = $this->getDoctrine()->getManager();
        $param= new ConfigExtension($em);
        $nb_om = $param->app_config('ORDRE_MISSION_INDEX');
        $nb_om++;
      
        if($ordremission->getLien()!=null){
            $filename = $ordremission->getLien();
        }else{
            $filename = 'default.pdf';
        }
   
       
       $dir = $this->getParameter('webroot_doc'). $ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom().'/Ordre_mission/' ;
          if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
          }

          if($ordremission->getPersonnel()->getTypePersonnelId()->getId()==2) {
            $html = $this->renderView('document/ordreMissionAd.html.twig', [
                'ordreMission' => $ordremission,
                'nb_om' => $nb_om,
            ]);
        }else{
            $html = $this->renderView('document/ordreMissionPr.html.twig', [
                'ordreMission' => $ordremission,
                'nb_om' => $nb_om,
             ]);
       }
       $data['dir'] = "/webroot/docs/".$ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordremission->getLien();
       $data['name'] = $ordremission->getDatedebut()->format('Y-m-d')." Ordre_mission_".$ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom().".pdf";

          if (!file_exists($dir.$filename)) {
            $filename = sha1(uniqid(mt_rand(), true)).'.pdf';
            $knpSnappyPdf->generateFromHtml($html,$dir.$filename);
            $ordremission->setLien($filename);
            $ordreMissionRepository->save($ordremission, true);
            $em->getRepository(Config::class)->updateBy('ORDRE_MISSION_INDEX', $nb_om);

         /*    return new PdfResponse(
                $knpSnappyPdf->getOutputFromHtml($html),
                $filename ,
            ); */
            $data['dir'] = "/webroot/docs/".$ordremission->getPersonnel()->GetNom().'_'.$ordremission->getPersonnel()->GetPrenom().'/Ordre_mission/'.$ordremission->getLien();

            return new PdfResponse(
                $knpSnappyPdf->getOutputFromHtml($html),
                $filename ,
            );
            //return new JsonResponse($data);

          }else{

            header("Content-type:application/pdf");
            header('Content-Disposition: attachment; filename="'.$data['name'].'"');
            // I used the first PDF I could find on the internet for the demo
            readfile($dir.$filename);
             //unlink($dir.$filename);
             //$knpSnappyPdf->generateFromHtml($html,$dir.$filename);
            //return new JsonResponse($data);
             
          }
          
    
        
    }




    #[Route('/ordremission_bloque_{id}', name: 'app_ordremission_bloque', methods: ['GET','POST'])]
    public function bloque(Request $request , $id): Response
    {
        $em = $this->getDoctrine()->getManager();
        $em->getRepository(Ordremission::class)->bloque_ordremission($id);
        return new JsonResponse('1');
    }

    #[Route('/ordremission_debloque_{id}', name: 'app_ordremission_debloque', methods: ['GET','POST'])]
    public function debloque(Request $request , $id): Response
    {
        $em = $this->getDoctrine()->getManager();
        $em->getRepository(Ordremission::class)->debloque_ordremission($id);
        return new JsonResponse('0');
    }



 /**
     *
     * @Security("is_granted('ROLE_ADMIN') or is_granted('ROLE_FINANCE_HISTO_EXCEL') or is_granted('ROLE_FINANCE') or is_granted('ROLE_DIR')   ")
     */
    #[Route('/get_last_arrete_pdf_all', name: 'get_last_arrete_pdf_all', methods: ['GET','POST'])]
    public function get_last_arrete_pdf_all(AvancementRepository $AvancementRepository ,  secure $security ): Response
    {


        $arrete = $AvancementRepository->find_last_grade_with_arrete_all();
    
        return new JsonResponse($arrete);
    }


/**
     *
     * @Security("is_granted('ROLE_ADMIN') or is_granted('ROLE_FINANCE_HISTO_EXCEL') or is_granted('ROLE_FINANCE') or is_granted('ROLE_DIR')   ")
     */
    #[Route('/paiement_om', name: 'paiement_om', methods: ['GET','POST'])]
    public function paiement_om(OrdreMissionRepository $ordreMissionRepository , PersonnelRepository $personnelRepository , secure $security ): Response
    {

        $perso = $personnelRepository->findAll();
    
        return $this->render('ordre_mission/paiement_om.html.twig',  [
            'perso' => $perso,
        ]);
    }


 /**
     *
     * @Security("is_granted('ROLE_ADMIN') or is_granted('ROLE_FINANCE_HISTO_EXCEL') or is_granted('ROLE_FINANCE') or is_granted('ROLE_DIR')  ")
     */
    #[Route('/paiement_om_dates_{start}_{end}', name: 'paiement_om_dates', methods: ['GET','POST'])]
    public function paiement_om_dates( PersonnelRepository $personnelRepository , secure $security , $start , $end )
    {

        $perso = $personnelRepository->personel_has_om_date($start , $end);

      //  dd($perso);
    
      return new JsonResponse($perso);
       // return $perso ;
    }



/**
     *
     * @Security("is_granted('ROLE_ADMIN') or is_granted('ROLE_FINANCE_HISTO_EXCEL') or is_granted('ROLE_FINANCE') or is_granted('ROLE_DIR') ")
     */
    #[Route('/paiement_om_deplacement_{id_perso}_{annee}', name: 'paiement_om_deplacement', methods: ['GET','POST'])]
    public function paiement_om_dep(OrdreMissionRepository $ordreMissionRepository , PersonnelRepository $personnelRepository , secure $security , $id_perso , $annee ): Response
    {

    $perso  = $personnelRepository->find($id_perso); 
    $oms =  $ordreMissionRepository->find_by_annee_and_persid_d_debut($annee,$perso->getId()) ;
      if(!$oms){
        $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
        return $this->redirectToRoute('paiement_om', [], Response::HTTP_SEE_OTHER);
      }
     
       $indeminite_array = null;
      

    $spreadsheet = new Spreadsheet();
    $em = $this->getDoctrine()->getManager();
    //Set metadata.
    $spreadsheet->getProperties()->setTitle("Déplacement");

    // Get the active sheet.
    $spreadsheet->setActiveSheetIndex(0);
    $worksheet = $spreadsheet->getActiveSheet();
    $spreadsheet->getActiveSheet()->getPageSetup()
    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

    $styleArrayTitle2 = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 8,
            'name' => 'Times New Roman'
            ),
   
            'alignment'=>array(
                'horizontal'=> Alignment::HORIZONTAL_CENTER,
                'vertical'=> Alignment::VERTICAL_CENTER
                ),
            'fill' => array(
                'type' => Fill::FILL_SOLID,
                'color' => array('rgb' => '008fb3')
                ),
 
    );
    $styleArrayTitle3 = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 8,
            'name' => 'Times New Roman'
            ),
   
       
            'fill' => array(
                'type' => Fill::FILL_SOLID,
                'color' => array('rgb' => '008fb3')
                ),
 
    );


    $styleArrayTitle = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 8,
            'name' => 'Times New Roman'
            ),
        'alignment'=>array(
            'horizontal'=> Alignment::HORIZONTAL_CENTER,
            'vertical'=> Alignment::VERTICAL_CENTER
            ),
        'fill' => array(
            'type' => Fill::FILL_SOLID,
            'color' => array('rgb' => '008fb3')
            ),
        'borders' => [ 'allBorders' => [ 'borderStyle' => Border::BORDER_THIN, 'color' => [ 'rgb' => '808080' ] ] ],
    );

    $styleArrayTitle1 = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 8,
            'name' => 'Times New Roman'
            ),
        'alignment'=>array(
            'horizontal'=> Alignment::HORIZONTAL_CENTER ,
            'vertical'=> Alignment::VERTICAL_CENTER
            ),
            'borders' => [ 'allBorders' => [ 'borderStyle' => Border::BORDER_THIN, 'color' => [ 'rgb' => '808080' ] ] ]

    );

    $worksheet->getColumnDimension('A')->setWidth(10);
    $worksheet->getColumnDimension('B')->setWidth(22);
    $worksheet->getColumnDimension('C')->setWidth(14);
    $worksheet->getColumnDimension('D')->setWidth(14);
    $worksheet->getColumnDimension('E')->setWidth(7);
    $worksheet->getColumnDimension('F')->setWidth(7);
    $worksheet->getColumnDimension('G')->setWidth(4);
    $worksheet->getColumnDimension('H')->setWidth(4);
    $worksheet->getColumnDimension('I')->setWidth(4);
    $worksheet->getColumnDimension('J')->setWidth(4);
    $worksheet->getColumnDimension('K')->setWidth(7);
    $worksheet->getColumnDimension('L')->setWidth(7);

    //Rename sheet
    $worksheet->setTitle('Déplacement');

    // $worksheet->mergeCells("B2:Z2");   
     $worksheet->getCell('A1')->setValue(' Université Abdelmalek Essaâdi ');

     $worksheet->getCell('A2')->setValue('ETABLISSEMENT :  ECOLE NATIONALE DES SCIENCES APPLIQUEES TANGER');

     $worksheet->getCell('B4')->setValue('Présentée Par : ');
     $worksheet->getCell('B5')->setValue('Grade (Dérnier Arrété) : ');
     $worksheet->getCell('B6')->setValue('Indice : ');



     $last_situation_with_arrete =  $em->getRepository(Avancement::class)->find_last_grade_with_arrete($perso->getId());

     $grade =  $em->getRepository(Grades::class)->find($last_situation_with_arrete[0]["grade_id"])->getdesignationFR()    ;
     $indice = $em->getRepository(Echelon::class)->find($last_situation_with_arrete[0]["echelon_id"] )->getDesignation()    ;


     $worksheet->getStyle('A1:E8')->applyFromArray($styleArrayTitle3);


    $worksheet->getCell('C4')->setValue($perso->getNom()." ".$perso->getPrenom());
    $worksheet->getCell('C5')->setValue($grade);
    $worksheet->getCell('C6')->setValue($indice);


 

  $worksheet->getCell('A8')->setValue('Exercice : '.$annee);
   $worksheet->mergeCells("A8:B8");
   $worksheet->getStyle("A8:B8")->getAlignment()->setWrapText(true);
   $worksheet->getStyle("A8:B8")->applyFromArray($styleArrayTitle1);

  $worksheet->getStyle('B9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('C9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('D9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('E9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('F9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('K9')->getAlignment()->setWrapText(true);

 

    $worksheet->getCell('A9')->setValue('Mois');
    $worksheet->getCell('B9')->setValue('Date des deplacements');
    $worksheet->getCell('C9')->setValue('Indication des Déplacements');
    $worksheet->getCell('D9')->setValue('Mode du Transport');
    $worksheet->getCell('E9')->setValue('Heure Départ');
    $worksheet->getCell('F9')->setValue('Heure Retour');
    $worksheet->getCell('G9')->setValue('D');
    $worksheet->getCell('H9')->setValue('R.M');
    $worksheet->getCell('I9')->setValue('R.S');
    $worksheet->getCell('J9')->setValue('Total');
    $worksheet->getCell('K9')->setValue('Taux Appliqué');
    $worksheet->getCell('L9')->setValue('Indémnité');

 

    $worksheet->getStyle('A9:L9')->applyFromArray($styleArrayTitle);



 /*    $worksheet->getStyle('A4:Z4')
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('09594C');  */
   

        $i=10;
        $totale_taux = 0;
        $totale_indeminte = 0;
        $totale = 0;

    foreach ($oms as $om) {

        $worksheet->getCell('B'.$i)->setValue("De ".$om->getDatedebut()->format('Y-m-d') . " à " .$om->getDatefin()->format('Y-m-d')  );
    


       $start = new DateTime($om->getDatedebut()->format('Y-m-d 7:00'));
       $end = new DateTime($om->getDatefin()->format('Y-m-d 23:00'));
       $taux_array = $this->countFullPeriodOccurrences($start, $end);

       $worksheet->getCell('C'.$i)->setValue($om->getDestination());
       $worksheet->getCell('E'.$i)->setValue("7h00");
       $worksheet->getCell('F'.$i)->setValue("23h00");
       $worksheet->getCell('D'.$i)->setValue($om->getmoyenTransport());


     

       $indeminite_array = $this->get_indemnite_deplacement($om->getPersonnel());

      // dd($indeminite_array);

       $worksheet->getCell('G'.$i)->setValue($taux_array['00-05']);
       $worksheet->getCell('H'.$i)->setValue($taux_array['11-14']);
       $worksheet->getCell('I'.$i)->setValue($taux_array['18-21']);

       $worksheet->getCell('K'.$i)->setValue($taux_array['totale']);
       $worksheet->getCell('J'.$i)->setValue($taux_array['totale']);
       $worksheet->getCell('L'.$i)->setValue($indeminite_array['moins_15j']);


       $totale_taux = $totale_taux +  $taux_array['totale'];
      

        $i++;

    }

    

    $numberToWords = new NumberToWords();
 
    $numberTransformer = $numberToWords->getNumberTransformer('fr');

    $totale = $indeminite_array['moins_15j'] * $totale_taux ;

    $totale_whole = floor($totale);
    $totale_fraction =  round( ($totale - $totale_whole) *100  , 2);

    if($totale_fraction!=0){
        $totale_words = "## ". $numberTransformer->toWords($totale_whole) . " Dirhams " . $numberTransformer->toWords($totale_fraction) ." Centimes" ." ## " ;
    }else{
        $totale_words = "## ". $numberTransformer->toWords($totale_whole) . " Dirhams " ." ## "  ;
    }




 
   //$worksheet->getCell('E'.($i+5))->setValue( $totale);

   $worksheet->getStyle('A9:L'.$i-1)->applyFromArray($styleArrayTitle1);



   $worksheet->mergeCells('H'.($i+1).':J'.($i+1));
   $worksheet->mergeCells('K'.($i+1).':L'.($i+1));
   
   $worksheet->getCell('H'.($i+1))->setValue("TOTALE:");
   $worksheet->getCell('K'.($i+1))->setValue("## ".$totale." ## " );
   $worksheet->getStyle('H'.($i+1).':L'.($i+1))->applyFromArray($styleArrayTitle1);

   

   $worksheet->mergeCells('B'.($i+1).':B'.($i+2));
   $worksheet->getCell('B'.$i+1)->setValue('Arreté à la somme de : ');
   $worksheet->getStyle('B'.$i+1)->applyFromArray($styleArrayTitle2);


   $worksheet->mergeCells('C'.($i+1).':F'.($i+2));
   $worksheet->getCell('C'.($i+1))->setValue( $totale_words);
   $worksheet->getStyle('C'.$i+1)->applyFromArray($styleArrayTitle2);



 

 

   
   $worksheet->getCell('A'.$i+4)->setValue(" Par le soussigné , qui atteste n'avoir bénéficié d'aucune réduction sur les sommes dont il demande le remboursement.");
   $worksheet->mergeCells("A".($i+4).":C".($i+5));
   $worksheet->getStyle("A".($i+4).":C".($i+6))->getAlignment()->setWrapText(true);
   $worksheet->getStyle("A".($i+4).":C".($i+6))->applyFromArray($styleArrayTitle2);

 
     // $worksheet->getCell('E'.$i+4)->setValue("Par le soussigné , qui atteste n'avoir bénéficié d'aucune réduction sur les sommes dont il demande le remboursement.");
   $worksheet->getCell('E'.$i+4)->setValue("Certifie que les déplacements mentionnés sur le présent état ont lieu pour les besoins du service ");
   $worksheet->mergeCells("E".($i+4).":L".($i+5));
   $worksheet->getStyle("E".($i+4).":L".($i+6))->getAlignment()->setWrapText(true);
   $worksheet->getStyle("E".($i+4).":L".($i+6))->applyFromArray($styleArrayTitle2);



   $worksheet->getCell('B'.($i+7))->setValue("LE SOUS-ORDONNATEUR" );
   $worksheet->getStyle('B'.($i+7))->getAlignment()->setWrapText(true);
   $worksheet->getStyle('B'.($i+7))->applyFromArray($styleArrayTitle2);

   $worksheet->getCell('F'.($i+7))->setValue("LE BENEFICIAIRE");
   $worksheet->mergeCells("F".($i+7).":L".($i+7));
   $worksheet->getStyle('F'.($i+7))->getAlignment()->setWrapText(true);
   $worksheet->getStyle('F'.($i+7))->applyFromArray($styleArrayTitle2);

    // Create your Office 2007 Excel (XLSX Format)
    $writer = new Xlsx($spreadsheet);
    
    // Create a Temporary file in the system
    $fileName = 'Indemnite_Deplacement_'.'.xlsx';
    $temp_file = tempnam(sys_get_temp_dir(), $fileName);
    
    // Create the excel file in the tmp directory of the system
    $writer->save($temp_file);
    
    // Return the excel file as an attachment
    return $this->file($temp_file, $fileName, ResponseHeaderBag::DISPOSITION_INLINE);

}







    function countFullPeriodOccurrences(DateTime $start, DateTime $end): array {
        $intervals = [
            '11-14' => ['11:00', '14:00'],
            '18-21' => ['18:00', '21:00'],
            '00-05' => ['00:00', '05:00'],
        ];
    
        $results = [
            '11-14' => 0,
            '18-21' => 0,
            '00-05' => 0,
        ];
    
        $currentDay = (clone $start)->setTime(0, 0);
    
        // Loop from start date to end date day by day
        while ($currentDay <= $end) {
            $dayStr = $currentDay->format('Y-m-d');
    
            foreach ($intervals as $label => [$from, $to]) {
                $intervalStart = new DateTime("$dayStr $from");
                $intervalEnd = new DateTime("$dayStr $to");
    
                if ($label === '00-05') {
                    $intervalStart->modify('+1 day');
                    $intervalEnd->modify('+1 day');
                }
    
                // Only count if full interval is within start and end
                if ($intervalStart >= $start && $intervalEnd <= $end) {
                    $results[$label]++;
                }
            }
    
            // Move to the next day
            $currentDay->modify('+1 day');
        }
    
        $totale = 0 ;
        foreach ($intervals as $key => $value) 
        {
            $totale = $totale + $results[$key] ;
        }
        $results['totale'] = $totale ;
        
        return $results;
    }
    

    function get_indemnite_deplacement($personel) {

        $array_indemnite = [] ;
        $array_indemnite["moins_15j"] = 0 ;
        $array_indemnite["plus_15j"] = 0 ;

        $em = $this->getDoctrine()->getManager();
        $last_situation_with_arrete =  $em->getRepository(Avancement::class)->find_last_grade_with_arrete($personel->getId());

      //  dd($last_situation_with_arrete);

        $grade =  $em->getRepository(Grades::class)->find($last_situation_with_arrete[0]["grade_id"])   ;

        $indice = $em->getRepository(Echelon::class)->find($last_situation_with_arrete[0]["echelon_id"] )->getDesignation()    ;
        $echelle =  $grade->getEchelle()   ;
        

    if($echelle!=NULL){

        if($echelle == '11' ){

            if(  preg_match("/^[a-zA-Z]+$/", $indice)  ){ // has alphabet

                $array_indemnite["moins_15j"] = 80 ;
                $array_indemnite["plus_15j"] = 65 ;

            } else{
                $array_indemnite["moins_15j"] = 80 ;
                $array_indemnite["plus_15j"] = 65 ;
            } 

        }

       

        if($echelle == '8' ||  $echelle == '9' || $echelle == '10' ){
            $array_indemnite["moins_15j"] = 60 ;
            $array_indemnite["plus_15j"] = 48 ;
        }

        if($echelle == '6' ||  $echelle == '7'){
            $array_indemnite["moins_15j"] = 40;
            $array_indemnite["plus_15j"] = 35 ;
        }



    }else{


        if( preg_match("/^[a-zA-Z]+$/", $indice) ){ // has alphabet
            $indice_big_number = 0;
            $indice_exploded =   explode("-", $indice)  ;

            if($indice_exploded){

                foreach ($indice_exploded as $key => $value) {

                    if(!preg_match("/^[a-zA-Z]+$/", $value)){
                        $indice_big_number = $value ;
                        break;
                    }
                    
                }

               }


               if ($indice_big_number >= 704) {
                
                $array_indemnite["moins_15j"] = 100 ;
                $array_indemnite["plus_15j"] = 80 ;

               }else{
                $array_indemnite["moins_15j"] = 80 ;
                $array_indemnite["plus_15j"] = 65 ;
               }
          

        }else{


            $indice_big_number = 0;
            $indice_exploded =   explode("-", $indice)  ;

               if($indice_exploded){

                $indice_big_number = max($indice_exploded);
        
               }

               if ($indice_big_number >= 704) {
                $array_indemnite["moins_15j"] = 100 ;
                $array_indemnite["plus_15j"] = 80 ;
               }else{
                $array_indemnite["moins_15j"] = 80 ;
                $array_indemnite["plus_15j"] = 65 ;
               }


        }

       
       

    }

       

       

        return $array_indemnite ;

    }











/**
     *
     * @Security("is_granted('ROLE_ADMIN') or is_granted('ROLE_FINANCE_HISTO_EXCEL') or is_granted('ROLE_FINANCE') or is_granted('ROLE_DIR')")
     */
    #[Route('/pday_excel_{id_perso}_{d_debut}_{d_fin}', name: 'pday_excel', methods: ['GET','POST'])]
    public function pday_excel(OrdreMissionRepository $ordreMissionRepository , PersonnelRepository $personnelRepository , secure $security , $id_perso , $d_debut , $d_fin ): Response
    {

    $perso  = $personnelRepository->find($id_perso); 
    $oms =  $ordreMissionRepository->find_by_annee_and_persid_d_debut($perso->getId(), $d_debut , $d_fin) ;
    $annee = date('Y', strtotime($d_debut));
      if(!$oms){
        $this->get('session')->getFlashBag()->add('danger', "MOD_DANGER");
        return $this->redirectToRoute('paiement_om', [], Response::HTTP_SEE_OTHER);
      }
     
       $indeminite_array = null;
      

    $spreadsheet = new Spreadsheet();
    $em = $this->getDoctrine()->getManager();
    //Set metadata.
    $spreadsheet->getProperties()->setTitle("Déplacement");

    // Get the active sheet.
    $spreadsheet->setActiveSheetIndex(0);
    $worksheet = $spreadsheet->getActiveSheet();
    $spreadsheet->getActiveSheet()->getPageSetup()
    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

    $styleArrayTitle2 = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 9,
            'name' => 'Times New Roman'
            ),
   
            'alignment'=>array(
                'horizontal'=> Alignment::HORIZONTAL_CENTER,
                'vertical'=> Alignment::VERTICAL_CENTER
                ),
            'fill' => array(
                'type' => Fill::FILL_SOLID,
                'color' => array('rgb' => '008fb3')
                ),
 
    );
    $styleArrayTitle3 = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 9,
            'name' => 'Times New Roman'
            ),
   
       
            'fill' => array(
                'type' => Fill::FILL_SOLID,
                'color' => array('rgb' => '008fb3')
                ),
 
    );


    $styleArrayTitle = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 9,
            'name' => 'Times New Roman'
            ),
        'alignment'=>array(
            'horizontal'=> Alignment::HORIZONTAL_CENTER,
            'vertical'=> Alignment::VERTICAL_CENTER
            ),
        'fill' => array(
            'type' => Fill::FILL_SOLID,
            'color' => array('rgb' => '008fb3')
            ),
        'borders' => [ 'allBorders' => [ 'borderStyle' => Border::BORDER_THIN, 'color' => [ 'rgb' => '808080' ] ] ],
    );

    $styleArrayTitle1 = array(
        'font' => array(
            'color' => array('rgb' => '161617'),
            'size' => 9,
            'name' => 'Times New Roman'
            ),
        'alignment'=>array(
            'horizontal'=> Alignment::HORIZONTAL_CENTER ,
            'vertical'=> Alignment::VERTICAL_CENTER
            ),
            'borders' => [ 'allBorders' => [ 'borderStyle' => Border::BORDER_THIN, 'color' => [ 'rgb' => '808080' ] ] ]

    );

    $worksheet->getColumnDimension('A')->setWidth(10);
    $worksheet->getColumnDimension('B')->setWidth(22);
    $worksheet->getColumnDimension('C')->setWidth(14);
    $worksheet->getColumnDimension('D')->setWidth(14);
    $worksheet->getColumnDimension('E')->setWidth(7);
    $worksheet->getColumnDimension('F')->setWidth(7);
    $worksheet->getColumnDimension('G')->setWidth(4);
    $worksheet->getColumnDimension('H')->setWidth(4);
    $worksheet->getColumnDimension('I')->setWidth(4);
    $worksheet->getColumnDimension('J')->setWidth(4);
    $worksheet->getColumnDimension('K')->setWidth(7);
    $worksheet->getColumnDimension('L')->setWidth(7);

    //Rename sheet
    $worksheet->setTitle('Déplacements');

    // $worksheet->mergeCells("B2:Z2");   
     $worksheet->getCell('A1')->setValue(' Université Abdelmalek Essaâdi ');

     $worksheet->getCell('A2')->setValue('ETABLISSEMENT : ECOLE NATIONALE DES SCIENCES APPLIQUEES TANGER');

     $worksheet->getCell('B4')->setValue('Présentée Par : ');
     $worksheet->getCell('B5')->setValue('Grade (Dérnier Arrété) :');
     $worksheet->getCell('B6')->setValue('Indice (Dérnier Arrété) :');



     $last_situation_with_arrete =  $em->getRepository(Avancement::class)->find_last_grade_with_arrete($perso->getId());

     if(!$last_situation_with_arrete){
        $this->get('session')->getFlashBag()->add('danger', "MOD_NO_ARRETE");
        return $this->redirectToRoute('paiement_om', [], Response::HTTP_SEE_OTHER);
     }

     $grade =  $em->getRepository(Grades::class)->find($last_situation_with_arrete[0]["grade_id"])->getdesignationFR()    ;
     $indice = $em->getRepository(Echelon::class)->find($last_situation_with_arrete[0]["echelon_id"] )->getDesignation()    ;


     $worksheet->getStyle('A1:E8')->applyFromArray($styleArrayTitle3);


    $worksheet->getCell('C4')->setValue($perso->getNom()." ".$perso->getPrenom());
    $worksheet->getCell('C5')->setValue($grade);
    $worksheet->getCell('C6')->setValue($indice);


 

  $worksheet->getCell('A8')->setValue('Exercice : '.$annee);
   $worksheet->mergeCells("A8:B8");
   $worksheet->getStyle("A8:B8")->getAlignment()->setWrapText(true);
   $worksheet->getStyle("A8:B8")->applyFromArray($styleArrayTitle1);

  $worksheet->getStyle('B9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('C9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('D9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('E9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('F9')->getAlignment()->setWrapText(true);
  $worksheet->getStyle('K9')->getAlignment()->setWrapText(true);

 

    $worksheet->getCell('A9')->setValue('Mois');
    $worksheet->getCell('B9')->setValue('Date des Déplacements');
    $worksheet->getCell('C9')->setValue('Indication des Déplacements');
    $worksheet->getCell('D9')->setValue('Mode du Transport');
    $worksheet->getCell('E9')->setValue('Heure Départ');
    $worksheet->getCell('F9')->setValue('Heure Retour');
    $worksheet->getCell('G9')->setValue('D');
    $worksheet->getCell('H9')->setValue('R.M');
    $worksheet->getCell('I9')->setValue('R.S');
    $worksheet->getCell('J9')->setValue('Total');
    $worksheet->getCell('K9')->setValue('Taux Appliqué');
    $worksheet->getCell('L9')->setValue('Indémnité');

 

    $worksheet->getStyle('A9:L9')->applyFromArray($styleArrayTitle);



 /*    $worksheet->getStyle('A4:Z4')
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('09594C');  */
   

         $starting_line = 10 ;
        $i=$starting_line;

        $totale_taux = 0;
       // $totale_indeminte = 0;
        $totale = 0;

    foreach ($oms as $om) {

      
       $start = new DateTime($om->getDatedebut()->format('Y-m-d 7:00:00'));
       $end = new DateTime($om->getDatefin()->format('Y-m-d 23:00:00'));

       $indeminite_array = $this->get_indemnite_deplacement($om->getPersonnel());


       $dates_inversee = false ;
       if($start > $end){

        $old_end = $end ;
        $end = $start ;
        $start = $old_end ;

        $dates_inversee = true;
       }

       $start = new DateTime( $start->format('Y-m-d 7:00:00') ) ;
       $end = new DateTime( $end->format('Y-m-d 23:00:00') );

       $om_days =  $ordreMissionRepository->getIntervalCountsPerDay( $start , $end );

     //  dd( $om_days);

           
        $keys = array_keys($om_days);
        $lastKey = end($keys);
        $firstKey = reset($keys); // optional

     
           if( count($keys) == 1 ){


            foreach ($om_days as $key => $value) {

            
                    $worksheet->getCell('C'.$i)->setValue( "Tanger - ". mb_convert_case($om->getDestination(), MB_CASE_TITLE, 'UTF-8') );
                    $worksheet->getCell('E'.$i)->setValue("7h00");
                    $worksheet->getCell('D'.$i)->setValue($om->getmoyenTransport());
                    $worksheet->getCell('F'.$i)->setValue("23h00");
                
        
                $date = new DateTime( $value['day'] ); // Example date
        
                $formatter = new \IntlDateFormatter(
                    'fr_FR',
                    \IntlDateFormatter::LONG,
                    \IntlDateFormatter::NONE,
                    'Europe/Paris',
                    \IntlDateFormatter::GREGORIAN,
                    'MMMM'
                );
                
                
                $monthName = $formatter->format($date);
        
        
                $worksheet->getCell('A'.$i)->setValue($monthName );
                $worksheet->getCell('B'.$i)->setValue( $value['day'] );
                $worksheet->getCell('G'.$i)->setValue($value['interval_00_05']);
                $worksheet->getCell('H'.$i)->setValue($value['interval_11_14']);
                $worksheet->getCell('I'.$i)->setValue($value['interval_18_21']);
                $worksheet->getCell('J'.$i)->setValue($value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21'] );
                $worksheet->getCell('K'.$i)->setValue($indeminite_array['moins_15j']);
                $worksheet->getCell('L'.$i)->setValue($indeminite_array['moins_15j']);
                $worksheet->getCell('L'.$i)->setValue($indeminite_array['moins_15j'] * ($value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21']));

                $totale_taux = $totale_taux + ( $value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21']) ;
                $totale = $totale + ( $indeminite_array['moins_15j'] * ( $value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21'] )) ;

                if($dates_inversee){
                    $worksheet->getStyle('A'.$i.':F'.$i)->getFill()->setFillType(Fill::FILL_SOLID);
                    $worksheet->getStyle('A'.$i.':F'.$i)->getFill()->getStartColor()->setARGB('FFFF00');
                    $dates_inversee = false;
                }

                $i++;
             }
        
            
             
              



           }else{
            foreach ($om_days as $key => $value) {

                if ($key === $firstKey) {
        
                    $worksheet->getCell('C'.$i)->setValue( "Tanger - ". mb_convert_case($om->getDestination(), MB_CASE_TITLE, 'UTF-8') );
                    $worksheet->getCell('E'.$i)->setValue("7h00");
                    $worksheet->getCell('F'.$i)->setValue("-");
                    $worksheet->getCell('D'.$i)->setValue($om->getmoyenTransport());
                }else{
                    $worksheet->getCell('C'.$i)->setValue("-");
                    $worksheet->getCell('E'.$i)->setValue("-");
                    $worksheet->getCell('F'.$i)->setValue("-");
                    $worksheet->getCell('D'.$i)->setValue("-");
                }
        
                if ($key === $lastKey) {
                   
                    $worksheet->getCell('C'.$i)->setValue(mb_convert_case($om->getDestination(), MB_CASE_TITLE, 'UTF-8')." - Tanger");
                    $worksheet->getCell('E'.$i)->setValue("-");
                    $worksheet->getCell('F'.$i)->setValue("23h00");
                    $worksheet->getCell('D'.$i)->setValue($om->getmoyenTransport());
                }
        
                $date = new DateTime( $value['day'] ); // Example date
        
                $formatter = new \IntlDateFormatter(
                    'fr_FR',
                    \IntlDateFormatter::LONG,
                    \IntlDateFormatter::NONE,
                    'Europe/Paris',
                    \IntlDateFormatter::GREGORIAN,
                    'MMMM'
                );
                
                
                $monthName = $formatter->format($date);
        
        
                $worksheet->getCell('A'.$i)->setValue($monthName );
                $worksheet->getCell('B'.$i)->setValue( $value['day'] );
                $worksheet->getCell('G'.$i)->setValue($value['interval_00_05']);
                $worksheet->getCell('H'.$i)->setValue($value['interval_11_14']);
                $worksheet->getCell('I'.$i)->setValue($value['interval_18_21']);
                $worksheet->getCell('J'.$i)->setValue($value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21'] );

                if($key > 14){
                    $indem = $indeminite_array['plus_15j'] ;
                }else{
                    $indem = $indeminite_array['moins_15j'] ;
                }


               $worksheet->getCell('K'.$i)->setValue($indem);
               $worksheet->getCell('L'.$i)->setValue($indem);
               $worksheet->getCell('L'.$i)->setValue($indem * ($value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21']));

                
                $totale_taux = $totale_taux + ( $value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21']) ;
                $totale = $totale + ($indem  *  ( $value['interval_00_05'] + $value['interval_11_14'] + $value['interval_18_21'] )  ) ;

                if($dates_inversee){
                    $worksheet->getStyle('A'.$i.':F'.$i)->getFill()->setFillType(Fill::FILL_SOLID);
                    $worksheet->getStyle('A'.$i.':F'.$i)->getFill()->getStartColor()->setARGB('F08080');
                }

                $i++;
             }
             $dates_inversee = false;
            
             
              
            
           }

    
      
      
       

      

      // dd($indeminite_array);

   
      

      

    }

    

////////////////////////// merging same month columns
          // Column with month names (e.g., A)
          $monthColumn = 'A';

          // Start from row 2 assuming row 1 is header
          $startRow = $starting_line;
          $highestRow = ($i-1);
          
          $currentMonth = '';
          $mergeStartRow = $startRow;
          
          for ($row = $startRow; $row <= $highestRow; $row++) {
              $monthValue = $worksheet->getCell("{$monthColumn}{$row}")->getValue();
              $nextMonthValue = $row < $highestRow ? $worksheet->getCell("{$monthColumn}" . ($row + 1))->getValue() : null;
          
              if ($monthValue !== $currentMonth) {
                  $currentMonth = $monthValue;
                  $mergeStartRow = $row;
              }
          
              if ($monthValue !== $nextMonthValue || $row == $highestRow) {
                  $mergeEndRow = $row;
          
                  // Merge if more than one row shares the same month
                  if ($mergeStartRow !== $mergeEndRow) {
                      $mergeRange = "{$monthColumn}{$mergeStartRow}:{$monthColumn}{$mergeEndRow}";
                      $worksheet->mergeCells($mergeRange);
                      // Optional: center align the merged cell
                      $worksheet->getStyle("{$monthColumn}{$mergeStartRow}")->getAlignment()->setVertical('center')->setHorizontal('center');
                  }
              }
          }
           
  //////////////////////////////////////////    




   $numberToWords = new NumberToWords();
 
    $numberTransformer = $numberToWords->getNumberTransformer('fr');

  //  $totale = $indeminite_array['moins_15j'] * $totale_taux ;

    $totale_whole = floor($totale);
    $totale_fraction =  round( ($totale - $totale_whole) *100  , 2);

    if($totale_fraction!=0){
        $totale_words = "## ". $numberTransformer->toWords($totale_whole) . " Dirhams " . $numberTransformer->toWords($totale_fraction) ." Centimes" ." ## " ;
    }else{
        $totale_words = "## ". $numberTransformer->toWords($totale_whole) . " Dirhams " ." ## "  ;
    }




 
   $worksheet->getCell('E'.($i+5))->setValue( $totale);

   $worksheet->getStyle('A9:L'.$i-1)->applyFromArray($styleArrayTitle1);



   $worksheet->mergeCells('H'.($i+1).':J'.($i+1));
   $worksheet->mergeCells('K'.($i+1).':L'.($i+1));
   
   $worksheet->getCell('H'.($i+1))->setValue("TOTALE:");
   $worksheet->getCell('K'.($i+1))->setValue("## ".$totale." ## " );
   $worksheet->getStyle('H'.($i+1).':L'.($i+1))->applyFromArray($styleArrayTitle1);

   

   $worksheet->mergeCells('B'.($i+1).':B'.($i+2));
   $worksheet->getCell('B'.$i+1)->setValue('Arreté à la somme de : ');
   $worksheet->getStyle('B'.$i+1)->applyFromArray($styleArrayTitle2);


   $worksheet->mergeCells('C'.($i+1).':F'.($i+2));
   $worksheet->getCell('C'.($i+1))->setValue( $totale_words);
   $worksheet->getStyle('C'.$i+1)->applyFromArray($styleArrayTitle2);



 

 

   
   $worksheet->getCell('A'.$i+4)->setValue(" Par le soussigné , qui atteste n'avoir bénéficié d'aucune réduction sur les sommes dont il demande le remboursement.");
   $worksheet->mergeCells("A".($i+4).":C".($i+5));
   $worksheet->getStyle("A".($i+4).":C".($i+6))->getAlignment()->setWrapText(true);
   $worksheet->getStyle("A".($i+4).":C".($i+6))->applyFromArray($styleArrayTitle2);

 
     // $worksheet->getCell('E'.$i+4)->setValue("Par le soussigné , qui atteste n'avoir bénéficié d'aucune réduction sur les sommes dont il demande le remboursement.");
   $worksheet->getCell('E'.$i+4)->setValue("Certifie que les déplacements mentionnés sur le présent état ont lieu pour les besoins du service ");
   $worksheet->mergeCells("E".($i+4).":L".($i+5));
   $worksheet->getStyle("E".($i+4).":L".($i+6))->getAlignment()->setWrapText(true);
   $worksheet->getStyle("E".($i+4).":L".($i+6))->applyFromArray($styleArrayTitle2);



   $worksheet->getCell('B'.($i+7))->setValue("LE SOUS-ORDONNATEUR" );
   $worksheet->getStyle('B'.($i+7))->getAlignment()->setWrapText(true);
   $worksheet->getStyle('B'.($i+7))->applyFromArray($styleArrayTitle2);

   $worksheet->getCell('F'.($i+7))->setValue("LE BENEFICIAIRE");
   $worksheet->mergeCells("F".($i+7).":L".($i+7));
   $worksheet->getStyle('F'.($i+7))->getAlignment()->setWrapText(true);
   $worksheet->getStyle('F'.($i+7))->applyFromArray($styleArrayTitle2);

    // Create your Office 2007 Excel (XLSX Format)
    $writer = new Xlsx($spreadsheet);
    
    // Create a Temporary file in the system
    $fileName = 'INDEMNITE DEPLACEMENT '.$perso->getNom()."_".$perso->getPrenom()."__".$d_debut ."__". $d_fin.'.xlsx';
    $temp_file = tempnam(sys_get_temp_dir(), $fileName);
    
    // Create the excel file in the tmp directory of the system
    $writer->save($temp_file);
    
    // Return the excel file as an attachment
    return $this->file($temp_file, $fileName, ResponseHeaderBag::DISPOSITION_INLINE);

}


















}
