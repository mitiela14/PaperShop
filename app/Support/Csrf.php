<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Jeton anti-CSRF stocké en session et injecté dans chaque formulaire POST.
 * La vérification se fait côté serveur avec hash_equals().
 */
class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public static function token(): string
    {
        Auth::start();
        $token = $_SESSION[self::SESSION_KEY] ?? null;

        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $_SESSION[self::SESSION_KEY] = $token;
        }

        return $token;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8')
            . '">';
    }

    public static function check(): bool
    {
        Auth::start();
        $expected = $_SESSION[self::SESSION_KEY] ?? null;
        $given = \Flight::request()->data->_csrf ?? '';

        if (!is_string($expected) || $expected === '' || !is_string($given) || $given === '') {
            return false;
        }

        return hash_equals($expected, $given);
    }

    /**
     * Interrompt la requête et renvoie l'utilisateur vers la page d'origine
     * (même hôte uniquement) avec un message compréhensible.
     */
    public static function requireValid(bool $allowUnverified = false): void
    {
        if (self::check()) {
            if (!$allowUnverified && Auth::check() && !Auth::emailVerified()) {
                $message = 'Votre compte est en lecture seule jusqu’à la vérification de votre adresse email. Déconnectez-vous pour demander un nouveau lien de vérification.';
                if (is_callable([\Flight::class, 'accessDenied'])) {
                    \Flight::accessDenied($message);
                } else {
                    \Flight::halt(403, $message);
                }
                exit;
            }

            return;
        }

        Auth::flash('error', 'Votre session a expiré ou le formulaire n’est plus valide. Veuillez réessayer.');
        \Flight::redirect(self::safeReferer());
        exit;
    }

    private static function safeReferer(): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer === '') {
            return '/';
        }

        $parts = parse_url($referer);
        if (!is_array($parts)) {
            return '/';
        }

        $host = $parts['host'] ?? '';
        $currentHost = $_SERVER['HTTP_HOST'] ?? '';
        if ($host !== '' && $currentHost !== '' && strcasecmp($host, $currentHost) !== 0) {
            return '/';
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return ($path === '' ? '/' : $path) . $query;
    }
}
