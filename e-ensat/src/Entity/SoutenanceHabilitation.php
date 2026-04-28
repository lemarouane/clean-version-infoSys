<?php

namespace App\Entity;

use App\Repository\SoutenanceHabilitationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SoutenanceHabilitationRepository::class)]
class SoutenanceHabilitation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $theme = null;

    #[ORM\Column(length: 255)]
    private ?string $discipline = null;

    #[ORM\Column(length: 255)]
    private ?string $specialite = null;

    #[ORM\Column(name: 'specialiteArabe', length: 255, nullable: true)]
    private ?string $specialiteArabe = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $start_hour = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $end_hour = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $salle = null;

    #[ORM\OneToMany(mappedBy: 'soutenance', targetEntity: JuryMember::class, cascade: ['persist', 'remove'])]
    private Collection $juryMembers;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Personnel $personnel = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nom = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prenom = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $corps_id_id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $designation_fr = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $designation_ar = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $birth_date = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $CIN = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nom_arabe = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prenom_arabe = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $province_fr = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $province_ar = null;

    #[ORM\Column(length: 1, nullable: true)]
    private ?string $genre = null;

    #[ORM\Column(length: 50)]
    private ?string $status = 'En cours';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $habilitationRequestPdf = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $recruitmentDecisionPdf = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $detailedCvPdf = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $researchSummaryPdf = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $publicationProofPdf = null;

    public function __construct()
    {
        $this->juryMembers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTheme(): ?string
    {
        return $this->theme;
    }

    public function setTheme(string $theme): static
    {
        $this->theme = $theme;
        return $this;
    }

    public function getDiscipline(): ?string
    {
        return $this->discipline;
    }

    public function setDiscipline(string $discipline): static
    {
        $this->discipline = $discipline;
        return $this;
    }

    public function getSpecialite(): ?string
    {
        return $this->specialite;
    }

    public function setSpecialite(string $specialite): static
    {
        $this->specialite = $specialite;
        return $this;
    }

    public function getSpecialiteArabe(): ?string
    {
        return $this->specialiteArabe;
    }

    public function setSpecialiteArabe(?string $specialiteArabe): static
    {
        $this->specialiteArabe = $specialiteArabe;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getStartHour(): ?string
    {
        return $this->start_hour ? $this->start_hour->format('H:i') : null;
    }

    public function setStartHour(?string $start_hour): static
    {
        $this->start_hour = $start_hour ? \DateTime::createFromFormat('H:i', $start_hour) : null;
        if ($this->start_hour) {
            $this->start_hour->setDate(1970, 1, 1); // Ensure date part is neutral
        }
        return $this;
    }

    public function getEndHour(): ?string
    {
        return $this->end_hour ? $this->end_hour->format('H:i') : null;
    }

    public function setEndHour(?string $end_hour): static
    {
        $this->end_hour = $end_hour ? \DateTime::createFromFormat('H:i', $end_hour) : null;
        if ($this->end_hour) {
            $this->end_hour->setDate(1970, 1, 1); // Ensure date part is neutral
        }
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

    /**
     * @return Collection<int, JuryMember>
     */
    public function getJuryMembers(): Collection
    {
        return $this->juryMembers;
    }

    public function addJuryMember(JuryMember $juryMember): static
    {
        if (!$this->juryMembers->contains($juryMember)) {
            $this->juryMembers->add($juryMember);
            $juryMember->setSoutenance($this);
        }
        return $this;
    }

    public function removeJuryMember(JuryMember $juryMember): static
    {
        if ($this->juryMembers->removeElement($juryMember)) {
            if ($juryMember->getSoutenance() === $this) {
                $juryMember->setSoutenance(null);
            }
        }
        return $this;
    }

    public function getPersonnel(): ?Personnel
    {
        return $this->personnel;
    }

    public function setPersonnel(?Personnel $personnel): static
    {
        $this->personnel = $personnel;
        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): static
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getCorpsIdId(): ?int
    {
        return $this->corps_id_id;
    }

    public function setCorpsIdId(?int $corps_id_id): static
    {
        $this->corps_id_id = $corps_id_id;
        return $this;
    }

    public function getDesignationFr(): ?string
    {
        return $this->designation_fr;
    }

    public function setDesignationFr(?string $designation_fr): static
    {
        $this->designation_fr = $designation_fr;
        return $this;
    }

    public function getDesignationAr(): ?string
    {
        return $this->designation_ar;
    }

    public function setDesignationAr(?string $designation_ar): static
    {
        $this->designation_ar = $designation_ar;
        return $this;
    }

    public function getBirthDate(): ?\DateTimeInterface
    {
        return $this->birth_date;
    }

    public function setBirthDate(?\DateTimeInterface $birth_date): static
    {
        $this->birth_date = $birth_date;
        return $this;
    }

    public function getCIN(): ?string
    {
        return $this->CIN;
    }

    public function setCIN(?string $CIN): static
    {
        $this->CIN = $CIN;
        return $this;
    }

    public function getNomArabe(): ?string
    {
        return $this->nom_arabe;
    }

    public function setNomArabe(?string $nom_arabe): static
    {
        $this->nom_arabe = $nom_arabe;
        return $this;
    }

    public function getPrenomArabe(): ?string
    {
        return $this->prenom_arabe;
    }

    public function setPrenomArabe(?string $prenom_arabe): static
    {
        $this->prenom_arabe = $prenom_arabe;
        return $this;
    }

    public function getProvinceFr(): ?string
    {
        return $this->province_fr;
    }

    public function setProvinceFr(?string $province_fr): static
    {
        $this->province_fr = $province_fr;
        return $this;
    }

    public function getProvinceAr(): ?string
    {
        return $this->province_ar;
    }

    public function setProvinceAr(?string $province_ar): static
    {
        $this->province_ar = $province_ar;
        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): static
    {
        $this->genre = $genre;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getHabilitationRequestPdf(): ?string
    {
        return $this->habilitationRequestPdf;
    }

    public function setHabilitationRequestPdf(?string $habilitationRequestPdf): static
    {
        $this->habilitationRequestPdf = $habilitationRequestPdf;
        return $this;
    }

    public function getRecruitmentDecisionPdf(): ?string
    {
        return $this->recruitmentDecisionPdf;
    }

    public function setRecruitmentDecisionPdf(?string $recruitmentDecisionPdf): static
    {
        $this->recruitmentDecisionPdf = $recruitmentDecisionPdf;
        return $this;
    }

    public function getDetailedCvPdf(): ?string
    {
        return $this->detailedCvPdf;
    }

    public function setDetailedCvPdf(?string $detailedCvPdf): static
    {
        $this->detailedCvPdf = $detailedCvPdf;
        return $this;
    }

    public function getResearchSummaryPdf(): ?string
    {
        return $this->researchSummaryPdf;
    }

    public function setResearchSummaryPdf(?string $researchSummaryPdf): static
    {
        $this->researchSummaryPdf = $researchSummaryPdf;
        return $this;
    }

    public function getPublicationProofPdf(): ?string
    {
        return $this->publicationProofPdf;
    }

    public function setPublicationProofPdf(?string $publicationProofPdf): static
    {
        $this->publicationProofPdf = $publicationProofPdf;
        return $this;
    }
}