<?php

namespace App\Entity;

use App\Repository\FccalendrierRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FccalendrierRepository::class)]
class Fccalendrier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

   /*  #[ORM\Column(length: 255, nullable: true)]
    private ?string $formation = null; */

    #[ORM\ManyToOne(inversedBy: 'fccalendriers')]
    private ?Personnel $personnel = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $datedebut = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $datefin = null;

    #[ORM\ManyToOne(inversedBy: 'fccalendriers')]
    private ?FiliereFc $filierefc = null;

    #[ORM\ManyToOne(inversedBy: 'fccalendriers')]
    private ?ProgrammeEmploi $programmeemploifc = null;


    public function getId(): ?int
    {
        return $this->id;
    }

   /*  public function getFormation(): ?string
    {
        return $this->formation;
    }

    public function setFormation(?string $formation): self
    {
        $this->formation = $formation;

        return $this;
    } */

    public function getPersonnel(): ?Personnel
    {
        return $this->personnel;
    }

    public function setPersonnel(?Personnel $personnel): self
    {
        $this->personnel = $personnel;

        return $this;
    }

    public function getDatedebut(): ?\DateTimeInterface
    {
        return $this->datedebut;
    }

    public function setDatedebut(?\DateTimeInterface $datedebut): self
    {
        $this->datedebut = $datedebut;

        return $this;
    }

    public function getDatefin(): ?\DateTimeInterface
    {
        return $this->datefin;
    }

    public function setDatefin(?\DateTimeInterface $datefin): self
    {
        $this->datefin = $datefin;

        return $this;
    }

    public function getFilierefc(): ?FiliereFc
    {
        return $this->filierefc;
    }

    public function setFilierefc(?FiliereFc $filierefc): self
    {
        $this->filierefc = $filierefc;

        return $this;
    }

    public function getProgrammeemploifc(): ?ProgrammeEmploi
    {
        return $this->programmeemploifc;
    }

    public function setProgrammeemploifc(?ProgrammeEmploi $programmeemploifc): self
    {
        $this->programmeemploifc = $programmeemploifc;

        return $this;
    }


}
