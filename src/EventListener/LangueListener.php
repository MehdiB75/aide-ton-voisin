<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Choisit la langue de chaque page, dans cet ordre :
 * 1. l'adresse, par exemple /?lang=es : ce sont les liens du menu des langues ;
 * 2. le dernier choix du visiteur, gardé dans un cookie ;
 * 3. la langue de son navigateur ;
 * 4. sinon l'anglais, première langue de la liste.
 *
 * Les textes traduits sont dans le dossier translations.
 */
class LangueListener implements EventSubscriberInterface
{
    /**
     * Les langues du site, dans l'ordre du menu. Pour en ajouter une : une ligne ici,
     * son code dans config/packages/translation.yaml et ses fichiers dans translations.
     */
    public const LANGUES = [
        'en' => 'English',
        'es' => 'Español',
        'ca' => 'Català',
        'fr' => 'Français',
    ];

    public const COOKIE = 'langue';

    public static function getSubscribedEvents(): array
    {
        return [
            // 40 : avant la recherche de la route (32), pour que la page 404 soit traduite aussi
            KernelEvents::REQUEST => ['choisir', 40],
            KernelEvents::RESPONSE => 'retenir',
        ];
    }

    public function choisir(RequestEvent $event): void
    {
        // une page peut en appeler une autre en interne : elle garde la même langue
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $langue = $this->langueDemandee($request->query->all())
            ?? $this->langueConnue($request->cookies->all()[self::COOKIE] ?? null)
            // compare les langues du navigateur avec les nôtres ; rien en commun : la première, l'anglais
            ?? $request->getPreferredLanguage(array_keys(self::LANGUES));

        $request->setLocale($langue);
    }

    public function retenir(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();

        // la même adresse existe en plusieurs langues : les caches doivent le savoir
        $response->setVary(['Accept-Language', 'Cookie'], false);

        // le visiteur vient de choisir une langue : on s'en souvient un an
        if ($langue = $this->langueDemandee($request->query->all())) {
            $response->headers->setCookie(
                Cookie::create(self::COOKIE, $langue, new \DateTimeImmutable('+1 year'))
                    ->withSecure($request->isSecure())
                    // la page hors-ligne.html lit ce cookie en JavaScript ; il ne contient rien de secret
                    ->withHttpOnly(false)
            );
        }
    }

    private function langueDemandee(array $parametres): ?string
    {
        return $this->langueConnue($parametres['lang'] ?? null);
    }

    /**
     * Renvoie la langue si le site la parle, sinon null. L'adresse et le cookie viennent
     * du visiteur : on n'accepte que ce qui est dans la liste.
     *
     * @param mixed $langue
     */
    private function langueConnue($langue): ?string
    {
        return is_string($langue) && isset(self::LANGUES[$langue]) ? $langue : null;
    }
}
