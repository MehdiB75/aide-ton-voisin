<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Parle avec Google pour "Continuer avec Google" (le protocole s'appelle OpenID Connect).
 *
 * 1. adresse() : on envoie le membre chez Google, qui lui demande de choisir son compte.
 * 2. Google le renvoie sur notre site avec un code, valable une seule fois.
 * 3. profil() : on échange ce code contre le profil (prénom, nom, e-mail).
 *
 * Le site ne voit jamais le mot de passe Google.
 * Documentation : https://developers.google.com/identity/openid-connect/openid-connect
 */
class GoogleConnexion
{
    private const ADRESSE_CONNEXION = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const ADRESSE_JETON = 'https://oauth2.googleapis.com/token';
    // l'endroit où l'on range les codes secrets pendant l'aller-retour chez Google
    private const SESSION = 'google_connexion';

    private $httpClient;
    private $clientId;
    private $clientSecret;

    /**
     * $googleClientId et $googleClientSecret viennent de .env.local (voir config/services.yaml).
     */
    public function __construct(HttpClientInterface $httpClient, string $googleClientId, string $googleClientSecret)
    {
        $this->httpClient = $httpClient;
        $this->clientId = $googleClientId;
        $this->clientSecret = $googleClientSecret;
    }

    /**
     * Sans identifiants Google dans .env.local, le bouton reste caché.
     */
    public function estActive(): bool
    {
        return '' !== $this->clientId && '' !== $this->clientSecret;
    }

    /**
     * L'adresse de la page Google où envoyer le membre.
     * $retour est la page de notre site où Google le renverra.
     */
    public function adresse(SessionInterface $session, string $retour): string
    {
        // trois suites de caractères au hasard, gardées en session et vérifiées au retour :
        $secrets = [
            'state' => bin2hex(random_bytes(16)),        // la réponse correspond bien à notre demande
            'nonce' => bin2hex(random_bytes(16)),        // le profil a bien été créé pour cette demande
            'verificateur' => bin2hex(random_bytes(32)), // un code volé en route est inutilisable (PKCE)
        ];
        $session->set(self::SESSION, $secrets);

        return self::ADRESSE_CONNEXION.'?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $retour,
            'response_type' => 'code',
            // on demande le minimum : l'identifiant, l'e-mail et le nom
            'scope' => 'openid email profile',
            'state' => $secrets['state'],
            'nonce' => $secrets['nonce'],
            'code_challenge' => $this->base64Url(hash('sha256', $secrets['verificateur'], true)),
            'code_challenge_method' => 'S256',
            // laisse choisir le compte, utile quand on en a plusieurs
            'prompt' => 'select_account',
        ]);
    }

    /**
     * Le profil du membre : ['sub' => identifiant Google, 'email' => ..., 'given_name' => prénom...]
     *
     * @throws \RuntimeException si la réponse n'est pas valable
     */
    public function profil(SessionInterface $session, string $code, string $state, string $retour): array
    {
        // remove() lit et efface : ces codes ne servent qu'une fois
        $secrets = $session->remove(self::SESSION);

        // hash_equals compare deux textes sans donner d'indice à un pirate
        if (!is_array($secrets) || '' === $code || !hash_equals($secrets['state'], $state)) {
            throw new \RuntimeException('Demande inconnue ou expirée.');
        }

        try {
            // de serveur à serveur : le secret ne passe jamais par le navigateur
            $reponse = $this->httpClient->request('POST', self::ADRESSE_JETON, [
                'timeout' => 10,
                'body' => [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'redirect_uri' => $retour,
                    'code_verifier' => $secrets['verificateur'],
                ],
            ])->toArray();
        } catch (ExceptionInterface $e) {
            // Google ne répond pas, ou refuse le code ou les identifiants
            throw new \RuntimeException('Google a refusé la demande : '.$e->getMessage(), 0, $e);
        }

        $profil = $this->lireJeton($reponse['id_token'] ?? '');

        // le profil vient de Google, a été créé pour notre site, pour cette demande, et n'a pas expiré
        $valable = in_array($profil['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            && ($profil['aud'] ?? '') === $this->clientId
            && hash_equals($secrets['nonce'], (string) ($profil['nonce'] ?? ''))
            && ($profil['exp'] ?? 0) > time()
            && !empty($profil['sub'])
            && !empty($profil['email']);

        // email_verified : Google a vérifié que l'adresse appartient bien à cette personne
        if (!$valable || true !== ($profil['email_verified'] ?? false)) {
            throw new \RuntimeException('Profil Google non valable.');
        }

        return $profil;
    }

    /**
     * Le jeton est fait de trois morceaux séparés par des points ; le profil est dans le deuxième.
     * Sa signature n'est pas vérifiée, car il arrive directement de Google par une connexion sécurisée.
     */
    private function lireJeton(string $jeton): array
    {
        $morceaux = explode('.', $jeton);
        $profil = json_decode((string) base64_decode(strtr($morceaux[1] ?? '', '-_', '+/')), true);

        return is_array($profil) ? $profil : [];
    }

    /**
     * Du base64 qui peut aller dans une adresse web (sans +, / ni =)
     */
    private function base64Url(string $texte): string
    {
        return rtrim(strtr(base64_encode($texte), '+/', '-_'), '=');
    }
}
