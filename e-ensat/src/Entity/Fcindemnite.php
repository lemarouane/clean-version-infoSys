<?php

namespace App\Entity;

use App\Repository\FcindemniteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FcindemniteRepository::class)]
class Fcindemnite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $intitule = null;

    #[ORM\Column(nullable: true)]
    private ?float $indemnitebrute = null;

    #[ORM\Column(nullable: true)]
    private ?float $ir = null;

    #[ORM\OneToMany(mappedBy: 'indemnite', targetEntity: Grades::class)]
    private Collection $grades;

    #[ORM\OneToMany(mappedBy: 'indemnite', targetEntity: Diplome::class)]
    private Collection $diplomes;


    public function __construct()
    {
        $this->grades = new ArrayCollection();
        $this->diplomes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIntitule(): ?string
    {
        return $this->intitule;
    }

    public function setIntitule(?string $intitule): self
    {
        $this->intitule = $intitule;

        return $this;
    }

    public function getIndemnitebrute(): ?float
    {
        return $this->indemnitebrute;
    }

    public function setIndemnitebrute(?float $indemnitebrute): self
    {
        $this->indemnitebrute = $indemnitebrute;

        return $this;
    }

    public function getIr(): ?float
    {
        return $this->ir;
    }

    public function setIr(?float $ir): self
    {
        $this->ir = $ir;

        return $this;
    }

    /**
     * @return Collection<int, Grades>
     */
    public function getGrades(): Collection
    {
        return $this->grades;
    }

    public function addGrade(Grades $grade): self
    {
        if (!$this->grades->contains($grade)) {
            $this->grades->add($grade);
            $grade->setIndemnite($this);
        }

        return $this;
    }

    public function removeGrade(Grades $grade): self
    {
        if ($this->grades->removeElement($grade)) {
            // set the owning side to null (unless already changed)
            if ($grade->getIndemnite() === $this) {
                $grade->setIndemnite(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Diplome>
     */
    public function getDiplomes(): Collection
    {
        return $this->diplomes;
    }

    public function addDiplome(Diplome $diplome): self
    {
        if (!$this->diplomes->contains($diplome)) {
            $this->diplomes->add($diplome);
            $diplome->setIndemnite($this);
        }

        return $this;
    }

    public function removeDiplome(Diplome $diplome): self
    {
        if ($this->diplomes->removeElement($diplome)) {
            // set the owning side to null (unless already changed)
            if ($diplome->getIndemnite() === $this) {
                $diplome->setIndemnite(null);
            }
        }

        return $this;
    }

 
}
