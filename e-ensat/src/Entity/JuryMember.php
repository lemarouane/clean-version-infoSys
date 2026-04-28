<?php

namespace App\Entity;

use App\Repository\JuryMemberRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: JuryMemberRepository::class)]
class JuryMember
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $juryNomArabe = null;

    #[ORM\Column(length: 255)]
    private ?string $juryPrenomArabe = null;

    #[ORM\Column(length: 255)]
    private ?string $juryNomFr = null;

    #[ORM\Column(length: 255)]
    private ?string $juryPrenomFr = null;

    #[ORM\Column(type: Types::JSON)]
    private array $roleJury = [];

    #[ORM\Column(length: 255, options: ['default' => 'Ensa de Tanger'])]
    private ?string $etablissement = 'ENSA de Tanger';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $etablissementArabe = null;

    #[ORM\ManyToOne(inversedBy: 'juryMembers')]
    #[ORM\JoinColumn(nullable: true)] // Changed from nullable: false to nullable: true
    private ?SoutenanceHabilitation $soutenance = null;
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getJuryNomArabe(): ?string
    {
        return $this->juryNomArabe;
    }

    public function setJuryNomArabe(string $juryNomArabe): static
    {
        $this->juryNomArabe = $juryNomArabe;
        return $this;
    }

    public function getJuryPrenomArabe(): ?string
    {
        return $this->juryPrenomArabe;
    }

    public function setJuryPrenomArabe(string $juryPrenomArabe): static
    {
        $this->juryPrenomArabe = $juryPrenomArabe;
        return $this;
    }

    public function getJuryNomFr(): ?string
    {
        return $this->juryNomFr;
    }

    public function setJuryNomFr(string $juryNomFr): static
    {
        $this->juryNomFr = $juryNomFr;
        return $this;
    }

    public function getJuryPrenomFr(): ?string
    {
        return $this->juryPrenomFr;
    }

    public function setJuryPrenomFr(string $juryPrenomFr): static
    {
        $this->juryPrenomFr = $juryPrenomFr;
        return $this;
    }

    public function getRoleJury(): array
    {
        return $this->roleJury;
    }

    public function setRoleJury(array $roleJury): static
    {
        $this->roleJury = $roleJury;
        return $this;
    }

    public function getEtablissement(): ?string
    {
        return $this->etablissement;
    }

    public function setEtablissement(string $etablissement): static
    {
        $this->etablissement = $etablissement;
        return $this;
    }

    public function getEtablissementArabe(): ?string
    {
        return $this->etablissementArabe;
    }

    public function setEtablissementArabe(?string $etablissementArabe): static
    {
        $this->etablissementArabe = $etablissementArabe;
        return $this;
    }

    public function getSoutenance(): ?SoutenanceHabilitation
    {
        return $this->soutenance;
    }

    public function setSoutenance(?SoutenanceHabilitation $soutenance): static
    {
        $this->soutenance = $soutenance;
        return $this;
    }
}