<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Enregistre et supprime les photos des membres et des annonces.
 *
 * On ne garde jamais le fichier envoyé : l'image est redessinée puis enregistrée en JPEG,
 * sous un nom tiré au hasard. Un fichier piégé ne peut donc pas arriver sur le site,
 * et les informations cachées de la photo (lieu GPS, modèle du téléphone) disparaissent.
 */
class PhotoManager
{
    public const PROFILS = 'profils';
    public const ANNONCES = 'annonces';

    private $dossierPhotos;

    public function __construct(string $dossierPhotos)
    {
        $this->dossierPhotos = $dossierPhotos;
    }

    /**
     * Photo de profil : carré de 400 pixels, pris au centre de l'image.
     */
    public function enregistrerProfil(string $fichier): string
    {
        $source = $this->ouvrir($fichier);
        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        $cote = min($largeur, $hauteur);

        $image = imagecreatetruecolor(400, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, (int) (($largeur - $cote) / 2), (int) (($hauteur - $cote) / 2), 400, 400, $cote, $cote);
        imagedestroy($source);

        return $this->sauver($this->redresser($image, $fichier), self::PROFILS);
    }

    /**
     * Photo d'annonce : image entière, 1200 pixels maximum.
     */
    public function enregistrerAnnonce(string $fichier): string
    {
        $source = $this->ouvrir($fichier);
        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        // jamais plus de 1 : une petite photo n'est pas agrandie
        $echelle = min(1, 1200 / max($largeur, $hauteur));
        $l = max(1, (int) round($largeur * $echelle));
        $h = max(1, (int) round($hauteur * $echelle));

        $image = imagecreatetruecolor($l, $h);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $l, $h, $largeur, $hauteur);
        imagedestroy($source);

        return $this->sauver($this->redresser($image, $fichier), self::ANNONCES);
    }

    public function supprimer(?string $photo, string $dossier): void
    {
        if ($photo) {
            (new Filesystem())->remove($this->dossierPhotos.'/'.$dossier.'/'.basename($photo));
        }
    }

    /**
     * @return resource|\GdImage
     */
    private function ouvrir(string $fichier)
    {
        // une photo de téléphone prend beaucoup de place une fois ouverte
        if ('-1' !== ini_get('memory_limit')) {
            ini_set('memory_limit', '256M');
        }

        $image = @imagecreatefromstring((string) file_get_contents($fichier));
        if (!$image) {
            throw new \InvalidArgumentException('Cette photo est illisible. Essaie avec une autre.');
        }

        return $image;
    }

    /**
     * Un téléphone enregistre souvent la photo couchée, avec une note "à tourner".
     *
     * @param resource|\GdImage $image
     *
     * @return resource|\GdImage
     */
    private function redresser($image, string $fichier)
    {
        if (!function_exists('exif_read_data') || !($exif = @exif_read_data($fichier))) {
            return $image;
        }

        $angles = [3 => 180, 6 => -90, 8 => 90];
        $angle = $angles[$exif['Orientation'] ?? 1] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }

    /**
     * @param resource|\GdImage $image
     */
    private function sauver($image, string $dossier): string
    {
        (new Filesystem())->mkdir($this->dossierPhotos.'/'.$dossier);

        $nom = bin2hex(random_bytes(16)).'.jpg';
        imageinterlace($image, 1);
        if (!imagejpeg($image, $this->dossierPhotos.'/'.$dossier.'/'.$nom, 82)) {
            throw new \RuntimeException('La photo n\'a pas pu être enregistrée.');
        }
        imagedestroy($image);

        return $nom;
    }
}
