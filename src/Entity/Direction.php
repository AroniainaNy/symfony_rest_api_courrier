<?php

namespace App\Entity;

use App\Repository\DirectionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DirectionRepository::class)]
class Direction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nomDirection = null;

    #[ORM\Column(length: 255)]
    private ?string $codeDirection = null;

    /**
     * @var Collection<int, User>
     */
    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'direction')]
    private Collection $users;

    /**
     * @var Collection<int, DirectionCourrier>
     */
    #[ORM\OneToMany(targetEntity: DirectionCourrier::class, mappedBy: 'direction')]
    private Collection $directionCourriers;

    public function __construct()
    {
        $this->users = new ArrayCollection();
        $this->directionCourriers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomDirection(): ?string
    {
        return $this->nomDirection;
    }

    public function setNomDirection(string $nomDirection): static
    {
        $this->nomDirection = $nomDirection;

        return $this;
    }

    public function getCodeDirection(): ?string
    {
        return $this->codeDirection;
    }

    public function setCodeDirection(string $codeDirection): static
    {
        $this->codeDirection = $codeDirection;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->setDirection($this);
        }

        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user)) {
            // set the owning side to null (unless already changed)
            if ($user->getDirection() === $this) {
                $user->setDirection(null);
            }
        }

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
            $directionCourrier->setDirection($this);
        }

        return $this;
    }

    public function removeDirectionCourrier(DirectionCourrier $directionCourrier): static
    {
        if ($this->directionCourriers->removeElement($directionCourrier)) {
            // set the owning side to null (unless already changed)
            if ($directionCourrier->getDirection() === $this) {
                $directionCourrier->setDirection(null);
            }
        }

        return $this;
    }
}
