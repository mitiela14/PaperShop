<?php

declare(strict_types=1);

namespace App\Support;

class Auth
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'nom' => (string) ($user['nom'] ?? ''),
            'prenom' => (string) ($user['prenom'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'role_id' => (int) ($user['role_id'] ?? 0),
            'role_nom' => (string) ($user['role_nom'] ?? ''),
            'email_verifie_le' => $user['email_verifie_le'] ?? null,
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }

        session_destroy();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        self::start();
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function emailVerified(): bool
    {
        $user = self::user();
        if ($user === null) {
            return true;
        }

        return is_string($user['email_verifie_le'] ?? null)
            && trim($user['email_verifie_le']) !== '';
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user === null ? null : (string) $user['role_nom'];
    }

    public static function hasRole(string ...$roles): bool
    {
        $role = self::role();
        if ($role === null) {
            return false;
        }

        foreach ($roles as $allowed) {
            if ($role === $allowed) {
                return true;
            }
        }

        return false;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            self::flash('error', 'Vous devez vous connecter pour accéder à cette page.');
            \Flight::redirect('/login');
            exit;
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();

        if (!self::hasRole(...$roles)) {
            if (is_callable([\Flight::class, 'accessDenied'])) {
                \Flight::accessDenied('Accès refusé. Vous n\'avez pas les droits nécessaires.');
            } else {
                \Flight::halt(403, 'Accès refusé. Vous n\'avez pas les droits nécessaires.');
            }
            exit;
        }
    }

    public static function flash(string $key, ?string $value = null): ?string
    {
        self::start();

        if ($value !== null) {
            $_SESSION['flash_' . $key] = $value;
            return null;
        }

        $flashKey = 'flash_' . $key;
        $message = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);

        return is_string($message) ? $message : null;
    }
}
