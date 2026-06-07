<?php

namespace App\Entity;

use App\Repository\CorrespondantRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CorrespondantRepository::class)]
class Correspondant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nomCorrespondant = null;

    #[ORM\Column(length: 255)]
    private ?string $adresseCorrespondant = null;

    #[ORM\Column(length: 255)]
    private ?string $telephoneCorrespondant = null;

    /**
     * @var Collection<int, CourrierSortant>
     */
    #[ORM\OneToMany(targetEntity: CourrierSortant::class, mappedBy: 'destinatire')]
    private Collection $courrierSortants;

    public function __construct()
    {
        $this->courrierSortants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomCorrespondant(): ?string
    {
        return $this->nomCorrespondant;
    }

    public function setNomCorrespondant(string $nomCorrespondant): static
    {
        $this->nomCorrespondant = $nomCorrespondant;

        return $this;
    }

    public function getAdresseCorrespondant(): ?string
    {
        return $this->adresseCorrespondant;
    }

    public function setAdresseCorrespondant(string $adresseCorrespondant): static
    {
        $this->adresseCorrespondant = $adresseCorrespondant;

        return $this;
    }

    public function getTelephoneCorrespondant(): ?string
    {
        return $this->telephoneCorrespondant;
    }

    public function setTelephoneCorrespondant(string $telephoneCorrespondant): static
    {
        $this->telephoneCorrespondant = $telephoneCorrespondant;

        return $this;
    }

    /**
     * @return Collection<int, CourrierSortant>
     */
    public function getCourrierSortants(): Collection
    {
        return $this->courrierSortants;
    }

    public function addCourrierSortant(CourrierSortant $courrierSortant): static
    {
        if (!$this->courrierSortants->contains($courrierSortant)) {
            $this->courrierSortants->add($courrierSortant);
            $courrierSortant->setDestinatire($this);
        }

        return $this;
    }

    public function removeCourrierSortant(CourrierSortant $courrierSortant): static
    {
        if ($this->courrierSortants->removeElement($courrierSortant)) {
            // set the owning side to null (unless already changed)
            if ($courrierSortant->getDestinatire() === $this) {
                $courrierSortant->setDestinatire(null);
            }
        }

        return $this;
    }
}
