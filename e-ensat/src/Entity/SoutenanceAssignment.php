<?php

namespace App\Entity;

use App\Repository\SoutenanceAssignmentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SoutenanceAssignmentRepository::class)]
class SoutenanceAssignment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $studentCode = null;

    #[ORM\Column(length: 255)]
    private ?string $studentName = null;

    #[ORM\ManyToOne(inversedBy: 'soutenanceAssignments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?FiliereSalleAssignment $filiereSalleAssignment = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTimeInterface $startHour = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTimeInterface $endHour = null;

    #[ORM\ManyToMany(targetEntity: Personnel::class, inversedBy: 'soutenanceAssignments')]
    private Collection $juries;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $salle = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $filiere = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $stageencadId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $encadrant = null;

    public function __construct()
    {
        $this->juries = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStudentCode(): ?string
    {
        return $this->studentCode;
    }

    public function setStudentCode(string $studentCode): static
    {
        $this->studentCode = $studentCode;
        return $this;
    }

    public function getStudentName(): ?string
    {
        return $this->studentName;
    }

    public function setStudentName(string $studentName): static
    {
        $this->studentName = $studentName;
        return $this;
    }

    public function getFiliereSalleAssignment(): ?FiliereSalleAssignment
    {
        return $this->filiereSalleAssignment;
    }

    public function setFiliereSalleAssignment(?FiliereSalleAssignment $filiereSalleAssignment): static
    {
        $this->filiereSalleAssignment = $filiereSalleAssignment;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getStartHour(): ?\DateTimeInterface
    {
        return $this->startHour;
    }

    public function setStartHour(\DateTimeInterface $startHour): static
    {
        $this->startHour = $startHour;
        return $this;
    }

    public function getEndHour(): ?\DateTimeInterface
    {
        return $this->endHour;
    }

    public function setEndHour(\DateTimeInterface $endHour): static
    {
        $this->endHour = $endHour;
        return $this;
    }

    /**
     * @return Collection<int, Personnel>
     */
    public function getJuries(): Collection
    {
        return $this->juries;
    }

    public function addJury(Personnel $jury): static
    {
        if (!$this->juries->contains($jury)) {
            $this->juries->add($jury);
        }
        return $this;
    }

    public function removeJury(Personnel $jury): static
    {
        $this->juries->removeElement($jury);
        return $this;
    }

    public function getSalle(): ?string
    {
        return $this->salle;
    }

    public function setSalle(?string $salle): static
    {
        $this->salle = $salle;
        return $this;
    }

    public function getFiliere(): ?string
    {
        return $this->filiere;
    }

    public function setFiliere(?string $filiere): static
    {
        $this->filiere = $filiere;
        return $this;
    }

    public function getStageencadId(): ?int
    {
        return $this->stageencadId;
    }

    public function setStageencadId(?int $stageencadId): static
    {
        $this->stageencadId = $stageencadId;
        return $this;
    }

    public function getEncadrant(): ?string
    {
        return $this->encadrant;
    }

    public function setEncadrant(?string $encadrant): static
    {
        $this->encadrant = $encadrant;
        return $this;
    }
}