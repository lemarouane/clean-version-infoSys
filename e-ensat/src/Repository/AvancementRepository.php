<?php

namespace App\Repository;

use App\Entity\Avancement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Avancement>
 *
 * @method Avancement|null find($id, $lockMode = null, $lockVersion = null)
 * @method Avancement|null findOneBy(array $criteria, array $orderBy = null)
 * @method Avancement[]    findAll()
 * @method Avancement[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AvancementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Avancement::class);
    }

    public function save(Avancement $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Avancement $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }


    public function find_last_grade_with_arrete($id_personel) {
        $query= "SELECT *  FROM `avancement` WHERE `personnel_id` = ".$id_personel." and date_deci = (SELECT MAX(date_deci) FROM avancement where  personnel_id = ".$id_personel." and arrete is not null )";

        $statement = $this->getEntityManager()->getConnection()->prepare($query);
        $result = $statement->executeQuery()->fetchAllAssociative(); 

        return  $result ;
     }


     public function find_last_grade_with_arrete_all() {
        $query= "SELECT A.personnel_id, A.arrete
FROM avancement A
JOIN (
  SELECT personnel_id, MAX(date_deci) AS max_deci
  FROM avancement
  WHERE arrete IS NOT NULL
  GROUP BY personnel_id
) M
  ON A.personnel_id = M.personnel_id
 AND A.date_deci     = M.max_deci
WHERE A.arrete IS NOT NULL";

        $statement = $this->getEntityManager()->getConnection()->prepare($query);
        $result = $statement->executeQuery()->fetchAllAssociative(); 

        return  $result ;
     }

//    /**
//     * @return Avancement[] Returns an array of Avancement objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Avancement
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
