<?php

namespace App\Repository;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\String\u;

/**
 * Les requêtes sur la table "annonce". On écrit en DQL, le SQL de Doctrine.
 * Les valeurs passent par setParameter() : cela empêche les injections SQL.
 *
 * @extends ServiceEntityRepository<Annonce>
 *
 * @method Annonce|null find($id, $lockMode = null, $lockVersion = null)
 * @method Annonce|null findOneBy(array $criteria, array $orderBy = null)
 * @method Annonce[]    findAll()
 * @method Annonce[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AnnonceRepository extends ServiceEntityRepository
{
    // les petits mots ignorés par la recherche : "une perceuse" cherche seulement "perceuse"
    private const MOTS_IGNORES = [
        'les', 'des', 'une', 'aux', 'mon', 'mes', 'par', 'sur', 'pour', 'avec', 'dans', 'besoin',
        // anglais, espagnol, catalan
        'the', 'and', 'for', 'with', 'need', 'una', 'uno', 'los', 'las', 'del', 'con', 'para', 'por', 'necesito', 'els', 'amb', 'per', 'necessito',
    ];

    private $translator;

    public function __construct(ManagerRegistry $registry, TranslatorInterface $translator)
    {
        $this->translator = $translator;
        parent::__construct($registry, Annonce::class);
    }

    public function add(Annonce $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Annonce $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Les annonces les plus récentes d'abord, filtrées si on le demande.
     * $texte : les mots tapés dans la barre de recherche.
     *
     * @return Annonce[]
     */
    public function search(?int $district, ?Category $category, string $texte = ''): array
    {
        // 'a' est le surnom de la table annonce dans la requête
        $qb = $this->createQueryBuilder('a')
            // on charge la catégorie, l'auteur et les likes en même temps : une seule requête SQL
            ->addSelect('c', 'u', 'l')
            ->join('a.category', 'c')
            ->join('a.user', 'u')
            // leftJoin et non join : on garde aussi les annonces sans aucun like
            ->leftJoin('a.likes', 'l')
            ->orderBy('a.id', 'DESC');

        // chaque filtre est ajouté seulement s'il est demandé
        if ($district) {
            $qb->andWhere('a.district = :district')->setParameter('district', $district);
        }

        $this->filtrer($qb, $category, $texte);

        return $qb->getQuery()->getResult();
    }

    /**
     * Les dernières annonces publiées, pour la page d'accueil.
     *
     * @return Annonce[]
     */
    public function dernieres(int $nombre): array
    {
        return $this->createQueryBuilder('a')
            ->addSelect('c', 'u')
            ->join('a.category', 'c')
            ->join('a.user', 'u')
            ->orderBy('a.id', 'DESC')
            // les likes ne sont pas chargés ici : avec eux, une annonce occupe plusieurs
            // lignes du résultat SQL, et la limite compterait mal
            ->setMaxResults($nombre)
            ->getQuery()
            ->getResult();
    }

    /**
     * Les annonces aimées par un membre, les plus récentes d'abord.
     *
     * @return Annonce[]
     */
    public function favoris(User $membre): array
    {
        return $this->createQueryBuilder('a')
            ->addSelect('c', 'u')
            ->join('a.category', 'c')
            ->join('a.user', 'u')
            // MEMBER OF : le membre est dans la liste des likes de l'annonce
            ->where(':membre MEMBER OF a.likes')
            ->setParameter('membre', $membre)
            ->orderBy('a.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Nombre d'annonces par arrondissement, pour le plan de Paris : [18 => 3, 11 => 2, ...]
     *
     * @return array<int, int>
     */
    public function countByDistrict(?Category $category = null, string $texte = ''): array
    {
        $qb = $this->createQueryBuilder('a')
            // équivaut à : SELECT district, COUNT(id) FROM annonce GROUP BY district
            ->select('a.district AS district, COUNT(a.id) AS total')
            ->join('a.category', 'c')
            ->groupBy('a.district');

        $this->filtrer($qb, $category, $texte);

        // transforme la liste de résultats en tableau [arrondissement => total]
        return array_column($qb->getQuery()->getArrayResult(), 'total', 'district');
    }

    /**
     * Les filtres communs à la liste et à la carte : la catégorie et le texte cherché.
     * Chaque mot doit se trouver dans le titre, la description ou le nom de la catégorie.
     */
    private function filtrer(QueryBuilder $qb, ?Category $category, string $texte): void
    {
        if ($category) {
            $qb->andWhere('a.category = :category')->setParameter('category', $category);
        }

        foreach ($this->mots($texte) as $i => $mot) {
            // LIKE '%mot%' : le mot peut être n'importe où dans le texte.
            // La base ne tient pas compte des majuscules ni des accents.
            // Chaque mot a son propre paramètre : mot0, mot1...
            $conditions = "a.title LIKE :mot$i OR a.content LIKE :mot$i OR c.name LIKE :mot$i";
            $qb->setParameter("mot$i", '%'.$mot.'%');

            // "taladro" : la base contient "perceuse", on cherche donc aussi les textes français correspondants
            if ($originaux = $this->originaux($mot)) {
                $conditions .= " OR a.title IN (:originaux$i) OR a.content IN (:originaux$i) OR c.name IN (:originaux$i)";
                $qb->setParameter("originaux$i", $originaux);
            }

            $qb->andWhere($conditions);
        }
    }

    /**
     * Les textes français dont la traduction, dans la langue de la page, contient ce mot.
     * Seuls les catégories et les annonces d'exemple sont traduits (translations/contenu.*.yaml).
     *
     * @return string[]
     */
    private function originaux(string $mot): array
    {
        if (!$this->translator instanceof TranslatorBagInterface) {
            return [];
        }

        // tableau [texte français => traduction], vide quand la page est en français
        $textes = $this->translator->getCatalogue($this->translator->getLocale())->all('contenu');
        $mot = $this->simplifier($mot);

        return array_keys(array_filter($textes, function (string $traduction) use ($mot) {
            return false !== strpos($this->simplifier($traduction), $mot);
        }));
    }

    /**
     * Enlève les majuscules et les accents : "Jardinería" devient "jardineria"
     */
    private function simplifier(string $texte): string
    {
        return u($texte)->ascii()->lower()->toString();
    }

    /**
     * Découpe "Une perceuse, un cours" en ['perceuse', 'cour'].
     *
     * @return string[]
     */
    private function mots(string $texte): array
    {
        // on coupe à chaque caractère qui n'est ni une lettre (\p{L}) ni un chiffre (\p{N})
        $tous = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($texte), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // on enlève les petits mots (le, un, d'...), qui sont dans presque toutes les annonces
        $utiles = array_filter($tous, function (string $mot) {
            return mb_strlen($mot) > 2 && !in_array($mot, self::MOTS_IGNORES, true);
        });

        // s'il ne reste rien, on cherche quand même ce qui a été tapé. Huit mots suffisent.
        $mots = array_slice($utiles ?: $tous, 0, 8);

        // sans le "s" ou le "x" final, le singulier et le pluriel trouvent les mêmes annonces
        return array_map(function (string $mot) {
            return mb_strlen($mot) > 3 ? preg_replace('/[sx]$/', '', $mot) : $mot;
        }, $mots);
    }
}
