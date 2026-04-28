<?php

namespace App\Repository;

use App\Entity\SoutenanceAssignment;
use App\Entity\FiliereSalleAssignment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SoutenanceAssignment>
 *
 * @method SoutenanceAssignment|null find($id, $lockMode = null, $lockVersion = null)
 * @method SoutenanceAssignment|null findOneBy(array $criteria, array $orderBy = null)
 * @method SoutenanceAssignment[]    findAll()
 * @method SoutenanceAssignment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SoutenanceAssignmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SoutenanceAssignment::class);
    }

    /**
     * Find soutenances that overlap with the given time slot for a specific filiere salle assignment and date.
     *
     * @param FiliereSalleAssignment $filiereSalle
     * @param \DateTime $date
     * @param \DateTime $startHour
     * @param \DateTime $endHour
     * @return SoutenanceAssignment[]
     */
    public function findOverlapping(
        FiliereSalleAssignment $filiereSalle,
        \DateTime $date,
        \DateTime $startHour,
        \DateTime $endHour
    ): array {
        return $this->createQueryBuilder('s')
            ->where('s.filiereSalleAssignment = :filiereSalle')
            ->andWhere('s.date = :date')
            ->andWhere('s.startHour < :endHour')
            ->andWhere('s.endHour > :startHour')
            ->setParameter('filiereSalle', $filiereSalle)
            ->setParameter('date', $date->format('Y-m-d'))
            ->setParameter('startHour', $startHour->format('H:i:s'))
            ->setParameter('endHour', $endHour->format('H:i:s'))
            ->getQuery()
            ->getResult();
    }

    /**
     * Find reserved hours for a specific filiere salle assignment and date.
     *
     * @param FiliereSalleAssignment $filiereSalle
     * @param \DateTime $date
     * @return array
     */
    public function findReservedHours(
        FiliereSalleAssignment $filiereSalle,
        \DateTime $date
    ): array {
        return $this->createQueryBuilder('s')
            ->select('s.studentCode, s.studentName, s.startHour, s.endHour')
            ->where('s.filiereSalleAssignment = :filiereSalle')
            ->andWhere('s.date = :date')
            ->setParameter('filiereSalle', $filiereSalle)
            ->setParameter('date', $date->format('Y-m-d'))
            ->orderBy('s.startHour', 'ASC')
            ->getQuery()
            ->getResult();
    }
}