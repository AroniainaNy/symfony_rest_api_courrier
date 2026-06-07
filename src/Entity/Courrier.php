<?php

namespace App\Entity;

use App\Repository\CourrierRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CourrierRepository::class)]
class Courrier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $reference = null;

    #[ORM\Column(length: 255)]
    private ?string $objet = null;

    #[ORM\Column(length: 255)]
    private ?string $situation = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $dateArriver = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $dateEnregistrement = null;

    #[ORM\Column(length: 255)]
    private ?string $pdfFile = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Correspondant $correspondant = null;

    /**
     * @var Collection<int, DirectionCourrier>
     */
    #[ORM\OneToMany(targetEntity: DirectionCourrier::class, mappedBy: 'courrier')]
    private Collection $directionCourriers;

    /**
     * @var Collection<int, Observation>
     */
    #[ORM\OneToMany(targetEntity: Observation::class, mappedBy: 'courrier')]
    private Collection $observations;

    /**
     * @var Collection<int, Transfert>
     */
    #[ORM\OneToMany(targetEntity: Transfert::class, mappedBy: 'courrier')]
    private Collection $transferts;

    #[ORM\Column(length: 255)]
    private ?string $categorie = null;

    public function __construct()
    {
        $this->directionCourriers = new ArrayCollection();
        $this->observations = new ArrayCollection();
        $this->transferts = new ArrayCollection();
    }

    // Getters et Setters...

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function getObjet(): ?string
    {
        return $this->objet;
    }

    public function setObjet(string $objet): self
    {
        $this->objet = $objet;

        return $this;
    }


    public function getSituation(): ?string
    {
        return $this->situation;
    }

    public function setSituation(string $situation): self
    {
        $this->situation = $situation;

        return $this;
    }


    public function getDateArriver(): ?\DateTimeInterface
    {
        return $this->dateArriver;
    }

    public function setDateArriver(\DateTimeInterface $dateArriver): self
    {
        $this->dateArriver = $dateArriver;

        return $this;
    }

    public function getDateEnregistrement(): ?\DateTimeInterface
    {
        return $this->dateEnregistrement;
    }

    public function setDateEnregistrement(\DateTimeInterface $dateEnregistrement): self
    {
        $this->dateEnregistrement = $dateEnregistrement;

        return $this;
    }

    public function getPdfFile(): ?string
    {
        return $this->pdfFile;
    }

    public function setPdfFile(string $pdfFile): self
    {
        $this->pdfFile = $pdfFile;

        return $this;
    }

    public function getCorrespondant(): ?Correspondant
    {
        return $this->correspondant;
    }

    public function setCorrespondant(?Correspondant $correspondant): static
    {
        $this->correspondant = $correspondant;

        return $this;
    }

    /**
     * @return Collection<int, DirectionCourrier>
     */
    public function getDirectionCourriers(): Collection
    {
        return $this->directionCourriers;
    }

    public function addDirectionCourrier(DirectionCourrier $directionCourrier): static
    {
        if (!$this->directionCourriers->contains($directionCourrier)) {
            $this->directionCourriers->add($directionCourrier);
            $directionCourrier->setCourrier($this);
        }

        return $this;
    }

    public function removeDirectionCourrier(DirectionCourrier $directionCourrier): static
    {
        if ($this->directionCourriers->removeElement($directionCourrier)) {
            // set the owning side to null (unless already changed)
            if ($directionCourrier->getCourrier() === $this) {
                $directionCourrier->setCourrier(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Observation>
     */
    public function getObservations(): Collection
    {
        return $this->observations;
    }

    public function addObservation(Observation $observation): static
    {
        if (!$this->observations->contains($observation)) {
            $this->observations->add($observation);
            $observation->setCourrier($this);
        }

        return $this;
    }

    public function removeObservation(Observation $observation): static
    {
        if ($this->observations->removeElement($observation)) {
            // set the owning side to null (unless already changed)
            if ($observation->getCourrier() === $this) {
                $observation->setCourrier(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Transfert>
     */
    public function getTransferts(): Collection
    {
        return $this->transferts;
    }

    public function addTransfert(Transfert $transfert): static
    {
        if (!$this->transferts->contains($transfert)) {
            $this->transferts->add($transfert);
            $transfert->setCourrier($this);
        }

        return $this;
    }

    public function removeTransfert(Transfert $transfert): static
    {
        if ($this->transferts->removeElement($transfert)) {
            // set the owning side to null (unless already changed)
            if ($transfert->getCourrier() === $this) {
                $transfert->setCourrier(null);
            }
        }

        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(string $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }
}
