<?php

namespace App\Entity;

use App\Repository\FinanceperiodeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FinanceperiodeRepository::class)]
class Financeperiode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

/*     #[ORM\Column(length: 255, nullable: true)]
    private ?string $libelle = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $periode = null;
 */
    #[ORM\Column(length: 1, nullable: true)]
    private ?string $actif = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $periodedebut = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $periodefin = null;

    #[ORM\OneToMany(mappedBy: 'fperiode', targetEntity: ProgrammeEmploi::class)]
    private Collection $programmeEmplois;

    public function __construct()
    {
        $this->programmeEmplois = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

   /*  public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): self
    {
        $this->libelle = $libelle;

        return $this;
    } */

   /*  public function getPeriode(): ?string
    {
        return $this->periode;
    }

    public function setPeriode(?string $periode): self
    {
        $this->periode = $periode;

        return $this;
    } */

    public function getActif(): ?string
    {
        return $this->actif;
    }

    public function setActif(?string $actif): self
    {
        $this->actif = $actif;

        return $this;
    }

    public function getPeriodedebut(): ?\DateTimeInterface
    {
        return $this->periodedebut;
    }

    public function setPeriodedebut(?\DateTimeInterface $periodedebut): self
    {
        $this->periodedebut = $periodedebut;

        return $this;
    }

    public function getPeriodefin(): ?\DateTimeInterface
    {
        return $this->periodefin;
    }

    public function setPeriodefin(?\DateTimeInterface $periodefin): self
    {
        $this->periodefin = $periodefin;

        return $this;
    }

    /**
     * @return Collection<int, ProgrammeEmploi>
     */
    public function getProgrammeEmplois(): Collection
    {
        return $this->programmeEmplois;
    }

    public function addProgrammeEmploi(ProgrammeEmploi $programmeEmploi): self
    {
        if (!$this->programmeEmplois->contains($programmeEmploi)) {
            $this->programmeEmplois->add($programmeEmploi);
            $programmeEmploi->setFperiode($this);
        }

        return $this;
    }

    public function removeProgrammeEmploi(ProgrammeEmploi $programmeEmploi): self
    {
        if ($this->programmeEmplois->removeElement($programmeEmploi)) {
            // set the owning side to null (unless already changed)
            if ($programmeEmploi->getFperiode() === $this) {
                $programmeEmploi->setFperiode(null);
            }
        }

        return $this;
    }
}
