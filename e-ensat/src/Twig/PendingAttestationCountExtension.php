<?php

namespace App\Twig;

use App\Repository\ValidatedDoctorantsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class PendingAttestationCountExtension extends AbstractExtension
{
    private $etudiantEntityManager;
    private $defaultEntityManager;
    private $security;
    private $validatedDoctorantsRepository;

    public function __construct(
        #[Autowired(property: 'etudiant')] EntityManagerInterface $etudiantEntityManager,
        EntityManagerInterface $defaultEntityManager,
        Security $security,
        ValidatedDoctorantsRepository $validatedDoctorantsRepository
    ) {
        $this->etudiantEntityManager = $etudiantEntityManager;
        $this->defaultEntityManager = $defaultEntityManager;
        $this->security = $security;
        $this->validatedDoctorantsRepository = $validatedDoctorantsRepository;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('get_pending_attestation_count', [$this, 'getPendingAttestationCount']),
            new TwigFunction('get_pending_formations_count', [$this, 'getPendingFormationsCount']),
            new TwigFunction('get_validated_formations_count', [$this, 'getValidatedFormationsCount']),
            new TwigFunction('get_pending_stages_count', [$this, 'getPendingStagesCount']),
            new TwigFunction('get_pending_soutenance_count', [$this, 'getPendingSoutenanceCount']),
            new TwigFunction('get_total_doctorants_count', [$this, 'getTotalDoctorantsCount']),
            new TwigFunction('get_total_production_scientifique_count', [$this, 'getTotalProductionScientifiqueCount']),
        ];
    }

    public function getPendingAttestationCount(): int
    {
        $conn = $this->etudiantEntityManager->getConnection();
        
        $sql = "
            SELECT COUNT(ai.id) AS pending_count
            FROM attestation_inscription ai
            WHERE ai.etat = 'En cours'
        ";
        
        try {
            $stmt = $conn->prepare($sql);
            $pendingCount = $stmt->executeQuery()->fetchOne();
            return (int)$pendingCount;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getPendingFormationsCount(): int
    {
        $user = $this->security->getUser();
        if (!$user || !in_array('ROLE_PROF', $user->getRoles()) || !$user->getPersonnel()) {
            return 0;
        }

        $personnel = $user->getPersonnel();
        $validatedDoctorants = $this->validatedDoctorantsRepository->findBy(['personnel' => $personnel]);
        $doctorantIds = array_map(fn($vd) => $vd->getDoctorant()->getId(), $validatedDoctorants);

        if (empty($doctorantIds)) {
            return 0;
        }

        $conn = $this->etudiantEntityManager->getConnection();
        $sql = '
            SELECT COUNT(*) as pending_count
            FROM formation_doctorale
            WHERE doctorant_id IN (:doctorantIds)
            AND status = :status
        ';
        
        try {
            $pendingCount = $conn->executeQuery(
                $sql,
                ['doctorantIds' => $doctorantIds, 'status' => 'En cours'],
                ['doctorantIds' => \Doctrine\DBAL\Connection::PARAM_INT_ARRAY]
            )->fetchOne();
            return (int)$pendingCount;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getValidatedFormationsCount(): int
    {
        $user = $this->security->getUser();
        if (!$user || !in_array('ROLE_DIR_ADJ', $user->getRoles())) {
            return 0;
        }

        $conn = $this->etudiantEntityManager->getConnection();
        $sql = "
            SELECT COUNT(*) as validated_count
            FROM formation_doctorale
            WHERE status = 'Validé par encadrant'
        ";
        
        try {
            $validatedCount = $conn->executeQuery($sql)->fetchOne();
            return (int)$validatedCount;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getPendingStagesCount(): int
    {
        $user = $this->security->getUser();
        if (!$user || !in_array('ROLE_DIR_ADJ', $user->getRoles())) {
            return 0;
        }

        $conn = $this->etudiantEntityManager->getConnection();
        $sql = "
            SELECT COUNT(*) as pending_count
            FROM stage_fd
            WHERE status = 'En cours'
        ";
        
        try {
            $pendingCount = $conn->executeQuery($sql)->fetchOne();
            return (int)$pendingCount;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getPendingSoutenanceCount(): int
    {
        $user = $this->security->getUser();
        if (!$user || !in_array('ROLE_DIR_ADJ', $user->getRoles()) && !in_array('ROLE_ADMIN', $user->getRoles())) {
            return 0;
        }

        $conn = $this->defaultEntityManager->getConnection();
        $sql = "
            SELECT COUNT(*) as pending_count
            FROM soutenance_habilitation
            WHERE status = 'En cours'
        ";
        
        try {
            $pendingCount = $conn->executeQuery($sql)->fetchOne();
            return (int)$pendingCount;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getTotalDoctorantsCount(): int
    {
        $user = $this->security->getUser();
        if (!$user) {
            return 0;
        }

        $total = 0;

        // Attestations d'inscription (ROLE_DIR_ADJ with DIR_2, DIRECTEUR, ROLE_DIR, ROLE_CHEF_SERV with SER_2)
        if (
            (in_array('ROLE_DIR_ADJ', $user->getRoles()) && in_array('DIR_2', $user->getCodes() ?? [])) ||
            in_array('DIRECTEUR', $user->getCodes() ?? []) ||
            in_array('ROLE_DIR', $user->getRoles()) ||
            (in_array('ROLE_CHEF_SERV', $user->getRoles()) && in_array('SER_2', $user->getCodes() ?? []))
        ) {
            $total += $this->getPendingAttestationCount();
        }

        // Attestation de formation doctorale (ROLE_PROF)
        if (in_array('ROLE_PROF', $user->getRoles())) {
            $total += $this->getPendingFormationsCount();
        }

        // Attestation de formations validées par encadrants and Stages (ROLE_DIR_ADJ with DIR_2, DIRECTEUR, ROLE_DIR)
        if (
            (in_array('ROLE_DIR_ADJ', $user->getRoles()) && in_array('DIR_2', $user->getCodes() ?? [])) ||
            in_array('DIRECTEUR', $user->getCodes() ?? []) ||
            in_array('ROLE_DIR', $user->getRoles())
        ) {
            $total += $this->getValidatedFormationsCount();
            $total += $this->getPendingStagesCount();
        }

        return $total;
    }

    public function getTotalProductionScientifiqueCount(): int
    {
        $user = $this->security->getUser();
        if (!$user) {
            return 0;
        }

        $total = 0;

        // Soutenances d’Habilitation (ROLE_DIR_ADJ with DIR_2, ROLE_ADMIN)
        if (
            (in_array('ROLE_DIR_ADJ', $user->getRoles()) && in_array('DIR_2', $user->getCodes() ?? [])) ||
            in_array('ROLE_ADMIN', $user->getRoles())
        ) {
            $total += $this->getPendingSoutenanceCount();
        }

        return $total;
    }
}