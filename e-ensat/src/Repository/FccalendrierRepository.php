<?php

namespace App\Repository;

use App\Entity\Fccalendrier;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Fccalendrier>
 *
 * @method Fccalendrier|null find($id, $lockMode = null, $lockVersion = null)
 * @method Fccalendrier|null findOneBy(array $criteria, array $orderBy = null)
 * @method Fccalendrier[]    findAll()
 * @method Fccalendrier[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FccalendrierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fccalendrier::class);
    }

    public function save(Fccalendrier $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Fccalendrier $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }


    public function findFFCexept($personnel,$id) {


        $query = $this->createQueryBuilder('f');
        $query->andWhere("f.personnel = (:pers)");
        $query->andWhere("f.id != (:id) ");
        $query->setParameter('pers', $personnel);
        $query->setParameter('id', $id);
   
        return $query->getQuery()->getResult();      
    }
    


    public function find_fc_by_annee($annee,$id_personel) {
             
        $query="select f from App\Entity\Fccalendrier f WHERE f.datedebut >= '".$annee."-01-01' and f.datefin <= '".$annee."-12-31' and f.personnel = ".$id_personel;
        $query = $this->getEntityManager()->createQuery($query);
        $result = $query->getResult();

    return  $result ;
    
    }

    public function calcule_days_par_mois($annee,$id_personel,$mois) {

             
        $query= "SELECT SUM(DATE_DIFF(f.datefin,f.datedebut)+1) as days_per_mois from App\Entity\Fccalendrier f where f.personnel = ".$id_personel." and f.datedebut >= '".$annee."-".$mois."-01'"." and f.datefin <= '".$annee."-".$mois."-31'";        ;
        $query = $this->getEntityManager()->createQuery($query);
        $result = $query->getResult();

        if($result[0]['days_per_mois']==null){
            $result = 0 ;
        }else{
            $result = $result[0]['days_per_mois'];
        }

       // dd($query);

    return  $result ;
    
    }


    



//    /**
//     * @return Fccalendrier[] Returns an array of Fccalendrier objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('f')
//            ->andWhere('f.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('f.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Fccalendrier
//    {
//        return $this->createQueryBuilder('f')
//            ->andWhere('f.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
