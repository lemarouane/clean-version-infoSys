<?php
// src/Repository/SiteCustomizationRepository.php
namespace App\Repository;

use App\Entity\SiteCustomization;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SiteCustomizationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SiteCustomization::class);
    }

    public function findByKey(string $key): ?SiteCustomization
    {
        return $this->findOneBy(['configKey' => $key]);
    }
}