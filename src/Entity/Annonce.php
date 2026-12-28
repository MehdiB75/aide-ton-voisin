<?php

namespace App\Entity;

use App\Repository\AnnonceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une annonce : un service proposé par un membre. Les lignes "ORM" décrivent la base,
 * les lignes "Assert" les règles vérifiées quand on valide le formulaire.
 *
 * @ORM\Entity(repositoryClass=AnnonceRepository::class)
 */
class Annonce
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Assert\NotBlank(message="Donne un titre à ton annonce.")
     * @Assert\Length(max=100)
     */
    private $title;

    /**
     * @ORM\Column(type="text")
     * @Assert\NotBlank(message="Décris le service que tu proposes.")
     */
    private $content;

    /**
     * L'auteur. ManyToOne : plusieurs annonces pour un membre.
     * nullable=false : une annonce a toujours un auteur.
     *
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="annonces")
     * @ORM\JoinColumn(nullable=false)
     */
    private $user;

    /**
     * La catégorie, choisie dans une liste
     *
     * @ORM\ManyToOne(targetEntity=Category::class, inversedBy="annonces")
     * @ORM\JoinColumn(nullable=false)
     * @Assert\NotNull(message="Choisis une catégorie.")
     */
    private $category;

    /**
     * L'arrondissement, de 1 à 20
     *
     * @ORM\Column(type="integer")
     * @Assert\NotNull(message="Choisis un arrondissement.")
     * @Assert\Range(min=1, max=20, notInRangeMessage="Paris compte 20 arrondissements : choisis de 1 à 20.")
     */
    private $district;

    /**
     * L'e-mail de l'auteur, visible seulement dans l'administration.
     * Sur le site, les membres s'écrivent avec la messagerie.
     *
     * @ORM\Column(type="string", length=50)
     * @Assert\NotBlank(message="Indique un e-mail de contact.")
     * @Assert\Email
     * @Assert\Length(max=50)
     */
    private $contact;

    /**
     * Nom du fichier dans public/uploads/annonces, vide s'il n'y a pas de photo
     *
     * @ORM\Column(type="string", length=40, nullable=true)
     */
    private $photo;

    /**
     * Les membres qui aiment cette annonce
     *
     * ManyToMany : un membre aime plusieurs annonces, une annonce est aimée par
     * plusieurs membres. Doctrine range ces couples dans la table annonce_like.
     *
     * @ORM\ManyToMany(targetEntity=User::class)
     * @ORM\JoinTable(name="annonce_like")
     */
    private $likes;

    public function __construct()
    {
        $this->likes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function getDistrict(): ?int
    {
        return $this->district;
    }

    public function setDistrict(?int $district): self
    {
        $this->district = $district;

        return $this;
    }

    public function getContact(): ?string
    {
        return $this->contact;
    }

    public function setContact(?string $contact): self
    {
        $this->contact = $contact;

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
     * @return Collection<int, User>
     */
    public function getLikes(): Collection
    {
        return $this->likes;
    }

    public function addLike(User $membre): self
    {
        // un membre ne compte qu'une fois
        if (!$this->likes->contains($membre)) {
            $this->likes[] = $membre;
        }

        return $this;
    }

    public function removeLike(User $membre): self
    {
        $this->likes->removeElement($membre);

        return $this;
    }
}
