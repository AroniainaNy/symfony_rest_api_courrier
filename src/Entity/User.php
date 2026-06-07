<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface; // Importez l'interface

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[Vich\Uploadable]
class User implements UserInterface, PasswordAuthenticatedUserInterface // Implémentez l'interface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;


    #[ORM\Column(length: 255, unique: true)]
    private ?string $emailUser = null;

    #[ORM\Column]
    private ?string $nomUser = null;

    #[ORM\Column]
    private ?string $prenomUser = null;

    #[ORM\Column]
    private ?string $telephoneUser = null;

    #[ORM\Column]
    private ?string $adresseUser = null;

    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    #[Vich\UploadableField(mapping: 'user_photos', fileNameProperty: 'photoName')]
    private ?File $photoFile = null;

    #[ORM\Column(nullable: true)]
    private ?string $photoName = null;


    #[ORM\ManyToOne(inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Direction $direction = null;

    /**
     * @var Collection<int, Observation>
     */
    #[ORM\OneToMany(targetEntity: Observation::class, mappedBy: 'user')]
    private Collection $observations;

    /**
     * @var Collection<int, Transfert>
     */
    #[ORM\OneToMany(targetEntity: Transfert::class, mappedBy: 'user')]
    private Collection $transferts;

    /**
     * @var Collection<int, CourrierSortant>
     */
    #[ORM\OneToMany(targetEntity: CourrierSortant::class, mappedBy: 'user')]
    private Collection $courrierSortants;

    public function __construct()
    {
        $this->observations = new ArrayCollection();
        $this->transferts = new ArrayCollection();
        $this->courrierSortants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }


    public function getEmailUser(): ?string
    {
        return $this->emailUser;
    }


    public function setEmailUser(string $emailUser): static
    {
        $this->emailUser = $emailUser;
        return $this;
    }

    public function getNomUser(): ?string
    {
        return $this->nomUser;
    }


    public function setNomUser(string $nomUser): static
    {
        $this->nomUser = $nomUser;
        return $this;
    }

    public function getPrenomUser(): ?string
    {
        return $this->prenomUser;
    }


    public function setPrenomUser(string $prenomUser): static
    {
        $this->prenomUser = $prenomUser;
        return $this;
    }

    public function getTelephoneUser(): ?string
    {
        return $this->telephoneUser;
    }


    public function setTelephoneUser(string $telephoneUser): static
    {
        $this->telephoneUser = $telephoneUser;
        return $this;
    }

    public function getAdresseUser(): ?string
    {
        return $this->adresseUser;
    }


    public function setAdresseUser(string $adresseUser): static
    {
        $this->adresseUser = $adresseUser;
        return $this;
    }

    public function getUserIdentifier(): string // Implémentez cette méthode
    {
        return $this->emailUser;  // Ou le champ que vous souhaitez utiliser comme identifiant
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }


    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }


    public function setPhotoFile(?File $photoFile = null): void
    {
        $this->photoFile = $photoFile;
    }

    public function getPhotoFile(): ?File
    {
        return $this->photoFile;
    }

    public function setPhotoName(?string $photoName): void
    {
        $this->photoName = $photoName;
    }

    public function getPhotoName(): ?string
    {
        return $this->photoName;
    }

    public function eraseCredentials(): void
    {
        // Ne rien faire ici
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
            $observation->setUser($this);
        }

        return $this;
    }

    public function removeObservation(Observation $observation): static
    {
        if ($this->observations->removeElement($observation)) {
            // set the owning side to null (unless already changed)
            if ($observation->getUser() === $this) {
                $observation->setUser(null);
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
            $transfert->setUser($this);
        }

        return $this;
    }

    public function removeTransfert(Transfert $transfert): static
    {
        if ($this->transferts->removeElement($transfert)) {
            // set the owning side to null (unless already changed)
            if ($transfert->getUser() === $this) {
                $transfert->setUser(null);
            }
        }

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
            $courrierSortant->setUser($this);
        }

        return $this;
    }

    public function removeCourrierSortant(CourrierSortant $courrierSortant): static
    {
        if ($this->courrierSortants->removeElement($courrierSortant)) {
            // set the owning side to null (unless already changed)
            if ($courrierSortant->getUser() === $this) {
                $courrierSortant->setUser(null);
            }
        }

        return $this;
    }
}