<?php

namespace App\Repository;

use App\Entity\SoutenanceHabilitation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SoutenanceHabilitation>
 *
 * @method SoutenanceHabilitation|null find($id, $lockMode = null, $lockVersion = null)
 * @method SoutenanceHabilitation|null findOneBy(array $criteria, array $orderBy = null)
 * @method SoutenanceHabilitation[]    findAll()
 * @method SoutenanceHabilitation[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SoutenanceHabilitationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SoutenanceHabilitation::class);
    }


    public function findJuryMemberById($id)
{
    return $this->getEntityManager()
        ->getRepository(JuryMember::class) // Adjust class name
        ->find($id);
}

//    /**
//     * @return SoutenanceHabilitation[] Returns an array of SoutenanceHabilitation objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?SoutenanceHabilitation
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
