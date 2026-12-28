<?php

namespace App\Service;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Écrit un arrondissement dans la langue de la page :
 * Paris 2nd en anglais, París 2.º en espagnol, París 2n en catalan, Paris 2e en français.
 */
class Arrondissement
{
    private $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    public function nom(int $numero): string
    {
        return $this->translator->trans('Paris').' '.$numero.$this->suffixe($numero);
    }

    /**
     * Les lettres à écrire après le numéro
     */
    public function suffixe(int $numero): string
    {
        switch ($this->translator->getLocale()) {
            case 'en':
                // 11th, 12th et 13th sont des exceptions
                if ($numero >= 11 && $numero <= 13) {
                    return 'th';
                }

                return [1 => 'st', 2 => 'nd', 3 => 'rd'][$numero % 10] ?? 'th';
            case 'es':
                return '.º';
            case 'ca':
                return [1 => 'r', 2 => 'n', 3 => 'r', 4 => 't'][$numero] ?? 'è';
            default:
                return 1 === $numero ? 'er' : 'e';
        }
    }
}
