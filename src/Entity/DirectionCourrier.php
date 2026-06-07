<?php

namespace App\Entity;

use App\Repository\DirectionCourrierRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DirectionCourrierRepository::class)]
class DirectionCourrier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $instructions = null;

    #[ORM\Column(length: 255)]
    private ?string $actions = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $dateConcerner = null;

    #[ORM\ManyToOne(inversedBy: 'directionCourriers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Direction $direction = null;

    #[ORM\ManyToOne(inversedBy: 'directionCourriers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Courrier $courrier = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInstructions(): ?string
    {
        return $this->instructions;
    }

    public function setInstructions(string $instructions): static
    {
        $this->instructions = $instructions;

        return $this;
    }

    public function getActions(): ?string
    {
        return $this->actions;
    }

    public function setActions(string $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    public function getDateConcerner(): ?\DateTimeInterface
    {
        return $this->dateConcerner;
    }

    public function setDateConcerner(\DateTimeInterface $dateConcerner): static
    {
        $this->dateConcerner = $dateConcerner;

        return $this;
    }

    public function getDirection(): ?Direction
    {
        return $this->direction;
    }

    public function setDirection(?Direction $direction): static
    {
        $this->direction = $direction;

        return $this;
    }

    public function getCourrier(): ?Courrier
    {
        return $this->courrier;
    }

    public function setCourrier(?Courrier $courrier): static
    {
        $this->courrier = $courrier;

        return $this;
    }
}
