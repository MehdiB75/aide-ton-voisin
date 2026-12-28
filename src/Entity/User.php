<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Un membre du site. Chaque propriété "ORM Column" est une colonne de la table "user".
 * Les getters lisent une valeur, les setters la changent et renvoient $this pour
 * pouvoir enchaîner : $user->setFirstname('Léa')->setLastname('Martin').
 *
 * @ORM\Entity(repositoryClass=UserRepository::class)
 * @UniqueEntity(fields={"email"}, message="Un compte existe déjà avec cet e-mail.")
 */
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * Sert d'identifiant de connexion, donc unique
     *
     * @ORM\Column(type="string", length=180, unique=true)
     */
    private $email;

    /**
     * Les droits : ["ROLE_ADMIN"], ou vide pour un membre ordinaire
     *
     * @ORM\Column(type="json")
     */
    private $roles = [];

    /**
     * Mot de passe haché, jamais le vrai. Vide pour un membre inscrit avec Google.
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private $password;

    /**
     * L'identifiant du membre chez Google, vide si son compte n'est pas relié.
     * On ne se fie pas à l'e-mail pour le reconnaître : il peut changer.
     *
     * @ORM\Column(type="string", length=255, nullable=true, unique=true)
     */
    private $googleId;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $firstname;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $lastname;

    /**
     * Un membre a plusieurs annonces. orphanRemoval : supprimer le membre
     * supprime aussi ses annonces.
     *
     * @ORM\OneToMany(targetEntity=Annonce::class, mappedBy="user", orphanRemoval=true)
     */
    private $annonces;

    /**
     * Nom du fichier dans public/uploads/profils, vide s'il n'y a pas de photo
     *
     * @ORM\Column(type="string", length=40, nullable=true)
     */
    private $photo;

    public function __construct()
    {
        // une collection est une liste gérée par Doctrine, vide au départ
        $this->annonces = new ArrayCollection();
    }

    // Comment afficher un membre quand on écrit juste {{ user }}, par exemple dans l'administration
    public function __toString(): string
    {
        return $this->firstname.' '.$this->lastname;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    /**
     * Ce qui identifie le membre pour Symfony : son e-mail.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @deprecated since Symfony 5.3, use getUserIdentifier instead
     */
    public function getUsername(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // tout le monde a au moins ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function setGoogleId(?string $googleId): self
    {
        $this->googleId = $googleId;

        return $this;
    }

    /**
     * Inutile avec les méthodes de hachage récentes, mais demandé par Symfony.
     *
     * @see UserInterface
     */
    public function getSalt(): ?string
    {
        return null;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials()
    {
        // rien à effacer : le mot de passe en clair n'est jamais gardé
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(?string $firstname): self
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(?string $lastname): self
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): self
    {
        $this->photo = $photo;

        return $this;
    }

    /**
     * @return Collection<int, Annonce>
     */
    public function getAnnonces(): Collection
    {
        return $this->annonces;
    }

    public function addAnnonce(Annonce $annonce): self
    {
        if (!$this->annonces->contains($annonce)) {
            $this->annonces[] = $annonce;
            $annonce->setUser($this);
        }

        return $this;
    }

    public function removeAnnonce(Annonce $annonce): self
    {
        if ($this->annonces->removeElement($annonce)) {
            // met aussi à jour l'autre côté de la relation
            if ($annonce->getUser() === $this) {
                $annonce->setUser(null);
            }
        }

        return $this;
    }
}
