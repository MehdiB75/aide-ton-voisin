<?php

namespace App\Command;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Entity\Message;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use App\Service\Demo;
use App\Service\PhotoManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Ajoute des membres et des annonces fictifs, avec des photos, des likes et des messages :
 * php bin/console app:donnees-demo
 *
 * Ainsi, la commande n'efface rien : elle ajoute seulement ce qui manque aux membres de
 * démonstration (adresses en @example.com). On peut donc la relancer sans risque.
 *
 * Pour une démo en ligne (DEMO_ACTIVE=1), on la lance chaque nuit avec --remise-a-zero :
 * elle efface alors tous les membres, sauf les vrais administrateurs, puis recommence.
 */
class DonneesDemoCommand extends Command
{
    private const MOT_DE_PASSE = 'voisins2023';

    private const CATEGORIES = [
        'Aide aux devoirs', 'Cours de langue', 'Garde d\'animaux', 'Garde d\'enfants',
        'Petits travaux', 'Plomberie', 'Prêt de matériel', 'Sport',
        'Cuisine', 'Démarches administratives', 'Informatique', 'Jardinage', 'Musique',
    ];

    // prénom, nom, administrateur ?
    private const MEMBRES = [
        ['Admin', 'Démo', true],
        ['Jean-Yves', 'Exemple', false],
        ['Mandy', 'Exemple', false],
        ['Myriam', 'Exemple', false],
        ['Farid', 'Exemple', false],
        ['Aïcha', 'Exemple', false],
        ['Bruno', 'Exemple', false],
        ['Camille', 'Exemple', false],
        ['Chloé', 'Exemple', false],
        ['David', 'Exemple', false],
        ['Élodie', 'Exemple', false],
        ['Fatou', 'Exemple', false],
        ['Hugo', 'Exemple', false],
        ['Inès', 'Exemple', false],
        ['Karim', 'Exemple', false],
        ['Léa', 'Exemple', false],
        ['Marcel', 'Exemple', false],
        ['Nadia', 'Exemple', false],
        ['Paulo', 'Exemple', false],
        ['Suzanne', 'Exemple', false],
        ['Thomas', 'Exemple', false],
    ];

    // titre, description, catégorie, arrondissement, prénom de l'auteur
    private const ANNONCES = [
        ['Prêt d\'une perceuse et d\'un escabeau', 'Perceuse à percussion, forets béton et bois, escabeau trois marches. Je les prête pour le week-end, à venir chercher près de la place d\'Italie.', 'Prêt de matériel', 13, 'Jean-Yves'],
        ['Montage de meubles en kit', 'Une étagère, un lit, une commode ? J\'ai les outils et la patience. Disponible en semaine, l\'après-midi.', 'Petits travaux', 5, 'Jean-Yves'],
        ['Réviser le brevet de maths', 'Deux heures le mercredi pour reprendre les fractions, Pythagore et les équations, à la bibliothèque du quartier.', 'Aide aux devoirs', 18, 'Mandy'],
        ['Promener votre chien le matin', 'Je cours tous les matins au bois de Vincennes et j\'emmène volontiers un chien sportif avec moi.', 'Garde d\'animaux', 12, 'Farid'],
        ['Nourrir votre chat pendant les vacances', 'Je passe une fois par jour : croquettes, litière et un peu de compagnie. Je vous envoie une photo à chaque visite.', 'Garde d\'animaux', 10, 'Myriam'],
        ['Conversation en anglais autour d\'un café', 'Franco-américaine, je propose une heure de discussion en anglais le samedi matin. Tous niveaux, ambiance détendue.', 'Cours de langue', 18, 'Mandy'],
        ['Remise en forme en plein air', 'Séance collective au Jardin des Plantes le dimanche à 10h. Débutants bienvenus, il suffit d\'une paire de baskets.', 'Sport', 5, 'Farid'],
        ['Aller chercher vos enfants à l\'école', 'Je récupère déjà mes deux enfants à 16h30, je peux en raccompagner un de plus dans le quartier.', 'Garde d\'enfants', 10, 'Myriam'],
        ['Fuite ou robinet qui goutte', 'Ancien plombier à la retraite, je viens regarder et je répare quand c\'est possible. Vous fournissez les pièces.', 'Plomberie', 13, 'Jean-Yves'],
        ['Premiers pas en musculation', 'Dix ans de pratique : je vous montre les bons gestes et je vous aide à construire un petit programme.', 'Sport', 5, 'Farid'],
        ['Lecture et devoirs du soir en primaire', 'De 17h à 18h le lundi et le jeudi, avec un goûter. Deux enfants maximum.', 'Aide aux devoirs', 10, 'Myriam'],
        ['Relire un CV en anglais', 'Envoyez-moi votre CV ou votre lettre, je corrige et je vous explique les changements.', 'Cours de langue', 11, 'Mandy'],
        ['Installer votre ordinateur ou votre box', 'Je branche, je règle et je vous explique tout calmement. Je passe le soir après 18h30.', 'Informatique', 15, 'Hugo'],
        ['Récupérer des photos sur un vieux téléphone', 'Apportez le téléphone et son chargeur : on transfère vos photos ensemble sur une clé USB.', 'Informatique', 14, 'Hugo'],
        ['Remplir un dossier administratif', 'CAF, impôts, logement : je vous aide à comprendre les courriers et à préparer les papiers demandés.', 'Démarches administratives', 19, 'Aïcha'],
        ['Traduire un courrier de l\'arabe au français', 'Pour une lettre simple ou un rendez-vous. Je peux aussi vous accompagner sur place le vendredi.', 'Démarches administratives', 20, 'Aïcha'],
        ['Rempoter vos plantes de balcon', 'J\'apporte les outils et un peu de terreau. Je donne aussi des boutures de menthe et de géranium.', 'Jardinage', 20, 'Suzanne'],
        ['Arroser vos plantes pendant l\'été', 'Je passe deux fois par semaine en juillet et en août. Laissez-moi simplement une petite liste.', 'Jardinage', 12, 'Suzanne'],
        ['Premiers accords de guitare', 'Une heure le samedi pour apprendre trois accords et une première chanson. Je peux prêter une guitare.', 'Musique', 11, 'Thomas'],
        ['Chanter ensemble le jeudi soir', 'Petit groupe d\'une dizaine de voisins, sans niveau demandé. On chante surtout de la variété française.', 'Musique', 9, 'Élodie'],
        ['Atelier cuisine sénégalaise', 'On prépare un mafé ou un yassa à plusieurs, puis on mange ensemble. Chacun apporte un ingrédient.', 'Cuisine', 18, 'Fatou'],
        ['Faire son pain à la maison', 'Je vous montre la recette et je vous donne un peu de levain pour continuer chez vous.', 'Cuisine', 3, 'Bruno'],
        ['Porter vos courses dans les étages', 'Pas d\'ascenseur ? Je monte vos sacs le mardi et le samedi matin.', 'Petits travaux', 9, 'Karim'],
        ['Aider pour un petit déménagement', 'Deux bras et un diable pour les cartons. Prévenez-moi une semaine avant.', 'Petits travaux', 17, 'Karim'],
        ['Fixer une étagère ou un cadre', 'Murs en plâtre ou en brique, j\'ai les chevilles qu\'il faut. Comptez une petite heure.', 'Petits travaux', 4, 'Marcel'],
        ['Prêt d\'une machine à coudre', 'Machine simple et robuste, avec quelques bobines. Je vous montre comment l\'enfiler.', 'Prêt de matériel', 2, 'Nadia'],
        ['Prêt d\'un appareil à raclette', 'Pour huit personnes. À rendre propre, c\'est tout ce que je demande !', 'Prêt de matériel', 17, 'Camille'],
        ['Raccourcir un pantalon', 'Ourlets et boutons à recoudre. Apportez le vêtement et le fil de la bonne couleur.', 'Petits travaux', 2, 'Nadia'],
        ['Pratiquer le portugais', 'Une heure de conversation pour préparer un voyage au Portugal ou au Brésil.', 'Cours de langue', 14, 'Paulo'],
        ['Débuter en espagnol', 'Pour adultes débutants : se présenter, commander, demander son chemin. Le lundi à 19h.', 'Cours de langue', 6, 'Inès'],
        ['Préparer le bac de français', 'Méthode du commentaire et entraînement à l\'oral. Je suis étudiante en lettres.', 'Aide aux devoirs', 6, 'Inès'],
        ['Physique-chimie au lycée', 'Je reprends les exercices avec votre enfant, de la seconde à la terminale.', 'Aide aux devoirs', 16, 'David'],
        ['Garder votre lapin ou votre hamster', 'J\'ai de la place et l\'habitude des petits animaux. Apportez la cage et la nourriture.', 'Garde d\'animaux', 15, 'Léa'],
        ['Garde d\'enfants le samedi matin', 'Le temps de vos courses, dessin et jeux de société avec les 4-8 ans.', 'Garde d\'enfants', 19, 'Chloé'],
        ['Course à pied au parc Monceau', 'Cinq kilomètres tranquilles le mercredi soir, on s\'attend toujours.', 'Sport', 8, 'Camille'],
        ['Yoga doux pour débutants', 'Le dimanche matin, avec des postures faciles. J\'ai deux tapis en plus.', 'Sport', 16, 'Léa'],
        ['Déboucher un évier', 'J\'ai un furet et une ventouse. Je vous montre comment faire pour la prochaine fois.', 'Plomberie', 1, 'Marcel'],
    ];

    // annonce => photo du dossier demo/annonces (une annonce sur deux environ)
    private const PHOTOS = [
        'Prêt d\'une perceuse et d\'un escabeau' => 'travaux',
        'Montage de meubles en kit' => 'meubles',
        'Réviser le brevet de maths' => 'aide-devoirs',
        'Promener votre chien le matin' => 'chien',
        'Nourrir votre chat pendant les vacances' => 'chat',
        'Conversation en anglais autour d\'un café' => 'cafe',
        'Fuite ou robinet qui goutte' => 'plombier',
        'Premiers pas en musculation' => 'halteres',
        'Lecture et devoirs du soir en primaire' => 'garde-enfants',
        'Installer votre ordinateur ou votre box' => 'ordinateur',
        'Rempoter vos plantes de balcon' => 'pots',
        'Arroser vos plantes pendant l\'été' => 'plante',
        'Premiers accords de guitare' => 'guitare',
        'Chanter ensemble le jeudi soir' => 'piano',
        'Faire son pain à la maison' => 'pain',
        'Prêt d\'une machine à coudre' => 'machine-a-coudre',
        'Prêt d\'un appareil à raclette' => 'fromage',
        'Garder votre lapin ou votre hamster' => 'lapin',
        'Déboucher un évier' => 'robinet',
    ];

    // expéditeur, destinataire, annonce, message, lu ?, écrit il y a combien d'heures
    private const MESSAGES = [
        ['Suzanne', 'Farid', 'Promener votre chien le matin', 'Bonjour Farid, mon chien Filou a six ans et beaucoup d\'énergie. Vous passez vers quelle heure ?', true, 50],
        ['Farid', 'Suzanne', 'Promener votre chien le matin', 'Bonjour Suzanne ! Vers 7h30, sauf le dimanche. On peut faire un premier essai mardi ?', true, 48],
        ['Suzanne', 'Farid', 'Promener votre chien le matin', 'Mardi, c\'est parfait. Je vous attends en bas de l\'immeuble avec la laisse.', true, 47],
        ['Farid', 'Bruno', 'Faire son pain à la maison', 'Salut Bruno, il te reste du levain ? J\'aimerais me lancer ce week-end.', true, 27],
        ['Bruno', 'Farid', 'Faire son pain à la maison', 'Oui, je t\'en garde un pot. Passe samedi matin, je te montre comment le nourrir.', false, 3],
        ['Léa', 'Farid', 'Premiers pas en musculation', 'Bonjour, je n\'ai jamais touché un haltère. Est-ce que vous prenez aussi les vrais débutants ?', false, 2],
        ['Thomas', 'Suzanne', 'Rempoter vos plantes de balcon', 'Bonjour Suzanne, il vous reste des boutures de menthe ? Je peux passer demain soir.', false, 4],
        ['Hugo', 'Fatou', 'Atelier cuisine sénégalaise', 'Bonjour Fatou, il reste une place pour le prochain mafé ? J\'apporte les légumes.', false, 5],
    ];

    protected static $defaultName = 'app:donnees-demo';
    protected static $defaultDescription = 'Ajoute des membres, des annonces, des photos et des messages fictifs, sans rien effacer';

    private $entityManager;
    private $userRepository;
    private $categoryRepository;
    private $hasher;
    private $photoManager;
    private $dossierDemo;
    private $environment;
    private $demo;

    public function __construct(EntityManagerInterface $entityManager, UserRepository $userRepository, CategoryRepository $categoryRepository, UserPasswordHasherInterface $hasher, PhotoManager $photoManager, string $dossierDemo, string $environment, Demo $demo)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->userRepository = $userRepository;
        $this->categoryRepository = $categoryRepository;
        $this->hasher = $hasher;
        $this->photoManager = $photoManager;
        $this->dossierDemo = $dossierDemo;
        $this->environment = $environment;
        $this->demo = $demo;
    }

    protected function configure(): void
    {
        $this->addOption('remise-a-zero', null, InputOption::VALUE_NONE, 'Efface d\'abord les membres, les annonces et les messages (démo en ligne seulement)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // des membres fictifs n'ont rien à faire sur un vrai site en ligne
        if ('prod' === $this->environment && !$this->demo->estActive()) {
            $io->error('Commande interdite en production, sauf pour une démo (DEMO_ACTIVE=1).');

            return Command::FAILURE;
        }

        if (!$input->getOption('remise-a-zero')) {
            return $this->remplir($io);
        }

        // jamais sur un site normal : on y perdrait les vrais membres
        if (!$this->demo->estActive()) {
            $io->error('La remise à zéro demande DEMO_ACTIVE=1 dans .env.local.');

            return Command::FAILURE;
        }

        // dans le Terminal, on demande confirmation ; la tâche de nuit s'en passe avec --no-interaction
        if ($input->isInteractive() && !$io->confirm('Effacer tous les membres, sauf les vrais administrateurs, avec leurs annonces et leurs messages ?', false)) {
            $io->warning('Rien n\'a été effacé. Pour une tâche automatique, ajouter --no-interaction.');

            return Command::FAILURE;
        }

        // une transaction : si le remplissage échoue, la base revient comme avant
        return $this->entityManager->wrapInTransaction(function () use ($io) {
            $this->vider();

            return $this->remplir($io);
        });
    }

    /**
     * Efface les membres, sauf les vrais administrateurs. Leurs annonces, leurs likes, leurs
     * messages et leurs photos partent avec eux.
     */
    private function vider(): void
    {
        foreach ($this->userRepository->findAll() as $membre) {
            $fictif = substr($membre->getEmail(), -strlen(Demo::DOMAINE)) === Demo::DOMAINE;
            if ($fictif || !in_array('ROLE_ADMIN', $membre->getRoles(), true)) {
                $this->entityManager->remove($membre);
            }
        }

        $this->entityManager->flush();
        // Doctrine oublie ce qu'il gardait en mémoire et relira la base
        $this->entityManager->clear();
    }

    /**
     * Ajoute ce qui manque.
     */
    private function remplir(SymfonyStyle $io): int
    {
        // Le mot de passe de démo est écrit dans le code, donc connu de tous. Sur une démo en ligne,
        // chaque membre en reçoit un au hasard : on entre par le bouton, et pas d'administrateur fictif.
        $enLigne = $this->demo->estActive();

        // 1. les catégories
        $categories = [];
        foreach (self::CATEGORIES as $nom) {
            // on reprend la catégorie si elle existe déjà
            $categories[$nom] = $this->categoryRepository->findOneBy(['name' => $nom]) ?? (new Category())->setName($nom);
            $this->entityManager->persist($categories[$nom]);
        }

        // 2. les membres
        $tous = [];    // tous les membres de démonstration
        $membres = []; // seulement ceux ajoutés cette fois-ci
        $slugger = new AsciiSlugger('fr');
        foreach (self::MEMBRES as [$prenom, $nom, $admin]) {
            if ($admin && $enLigne) {
                continue;
            }

            // "Élodie" devient "elodie@example.com"
            $email = $slugger->slug($prenom)->lower().'@example.com';
            $tous[$prenom] = $this->userRepository->findOneBy(['email' => $email]);
            if ($tous[$prenom]) {
                continue;
            }

            $membre = (new User())
                ->setFirstname($prenom)
                ->setLastname($nom)
                ->setEmail($email)
                ->setRoles($admin ? ['ROLE_ADMIN'] : []);
            // même hachage que lors d'une vraie inscription
            $membre->setPassword($this->hasher->hashPassword($membre, $enLigne ? bin2hex(random_bytes(16)) : self::MOT_DE_PASSE));

            $membres[$prenom] = $tous[$prenom] = $membre;
            $this->entityManager->persist($membre);
        }

        // 3. les annonces des membres ajoutés
        $total = 0;
        foreach (self::ANNONCES as [$titre, $texte, $categorie, $arrondissement, $prenom]) {
            // ce membre était déjà là : on ne touche pas à ses annonces
            if (!isset($membres[$prenom])) {
                continue;
            }

            $annonce = (new Annonce())
                ->setTitle($titre)
                ->setContent($texte)
                ->setCategory($categories[$categorie])
                ->setDistrict($arrondissement)
                ->setUser($membres[$prenom])
                ->setContact($membres[$prenom]->getEmail());
            $this->entityManager->persist($annonce);
            ++$total;
        }

        // flush() envoie tout en base d'un coup
        $this->entityManager->flush();

        // 4. ce qui manque aux membres de démonstration
        $photos = $this->ajouterPhotos($tous);
        $likes = $this->ajouterLikes($tous);
        $messages = $this->ajouterMessages($tous);
        $this->entityManager->flush();

        $io->success(sprintf(
            'Ajoutés : %d membres, %d annonces, %d photos, %d likes et %d messages fictifs.',
            count($membres), $total, $photos, $likes, $messages
        ));
        if ($enLigne) {
            return Command::SUCCESS;
        }

        $io->table(['Compte', 'E-mail', 'Mot de passe'], [
            ['Administrateur', 'admin@example.com', self::MOT_DE_PASSE],
            ['Membre', 'farid@example.com', self::MOT_DE_PASSE],
        ]);

        return Command::SUCCESS;
    }

    /**
     * Une photo pour chaque membre et pour une annonce sur deux, s'ils n'en ont pas déjà une.
     *
     * @param User[] $membres
     */
    private function ajouterPhotos(array $membres): int
    {
        $total = 0;
        $slugger = new AsciiSlugger('fr');

        foreach ($membres as $prenom => $membre) {
            if (!$membre->getPhoto()) {
                $membre->setPhoto($this->photoManager->enregistrerProfil($this->dossierDemo.'/profils/'.$slugger->slug($prenom)->lower().'.jpg'));
                ++$total;
            }
        }

        foreach ($this->annonces($membres) as $annonce) {
            $photo = self::PHOTOS[$annonce->getTitle()] ?? null;
            if ($photo && !$annonce->getPhoto()) {
                $annonce->setPhoto($this->photoManager->enregistrerAnnonce($this->dossierDemo.'/annonces/'.$photo.'.jpg'));
                ++$total;
            }
        }

        return $total;
    }

    /**
     * Quelques likes sur les annonces de démonstration qui n'en ont aucun.
     *
     * @param User[] $membres
     */
    private function ajouterLikes(array $membres): int
    {
        $total = 0;
        $liste = array_values($membres);

        foreach ($this->annonces($membres) as $i => $annonce) {
            if (!$annonce->getLikes()->isEmpty()) {
                continue;
            }

            // de 0 à 7 likes, toujours les mêmes d'une installation à l'autre
            for ($n = 0; $n < $i * 5 % 8; ++$n) {
                $membre = $liste[($i + $n * 3) % count($liste)];
                if ($membre !== $annonce->getUser()) {
                    $annonce->addLike($membre);
                    ++$total;
                }
            }
        }

        return $total;
    }

    /**
     * Des conversations entre membres de démonstration, s'ils ne se sont encore jamais écrit.
     *
     * @param User[] $membres
     */
    private function ajouterMessages(array $membres): int
    {
        $messageRepository = $this->entityManager->getRepository(Message::class);
        if ($messageRepository->count(['sender' => array_values($membres)])) {
            return 0;
        }

        $annonces = [];
        foreach ($this->annonces($membres) as $annonce) {
            $annonces[$annonce->getTitle()] = $annonce;
        }

        foreach (self::MESSAGES as [$de, $a, $titre, $texte, $lu, $heures]) {
            $date = new \DateTimeImmutable('-'.$heures.' hours');
            $this->entityManager->persist((new Message())
                ->setSender($membres[$de])
                ->setRecipient($membres[$a])
                ->setAnnonce($annonces[$titre] ?? null)
                ->setContent($texte)
                ->setCreatedAt($date)
                ->setReadAt($lu ? $date->modify('+1 hour') : null));
        }

        return count(self::MESSAGES);
    }

    /**
     * @param User[] $membres
     *
     * @return Annonce[]
     */
    private function annonces(array $membres): array
    {
        return $this->entityManager->getRepository(Annonce::class)->findBy(['user' => array_values($membres)], ['id' => 'ASC']);
    }
}
