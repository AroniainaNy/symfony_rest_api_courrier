<?php

namespace App\Entity;

use App\Repository\CourrierSortantRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CourrierSortantRepository::class)]
class CourrierSortant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $referenceSortant = null;

    #[ORM\ManyToOne(inversedBy: 'courrierSortants')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Correspondant $destinatire = null;

    #[ORM\Column(length: 255)]
    private ?string $Objet = null;


    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(length: 255)]
    private ?string $pdfFile = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)] // Type DATE ici
    private ?\DateTimeInterface $dateSortant = null;

    #[ORM\ManyToOne(inversedBy: 'courrierSortants')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReferenceSortant(): ?string
    {
        return $this->referenceSortant;
    }

    public function setReferenceSortant(string $referenceSortant): static
    {
        $this->referenceSortant = $referenceSortant;

        return $this;
    }

    public function getDestinatire(): ?Correspondant
    {
        return $this->destinatire;
    }

    public function setDestinatire(?Correspondant $destinatire): static
    {
        $this->destinatire = $destinatire;

        return $this;
    }

    public function getObjet(): ?string
    {
        return $this->Objet;
    }

    public function setObjet(string $Objet): static
    {
        $this->Objet = $Objet;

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

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDateSortant(): ?\DateTimeInterface
    {
        return $this->dateSortant;
    }

    public function setDateSortant(\DateTimeInterface $dateSortant): static
    {
        $this->dateSortant = $dateSortant;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }
}
