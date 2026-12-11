<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\HistoriqueAction;
use App\Models\Utilisateur;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\RequestUrl;
use PDOException;
use Throwable;

class AuthController
{
    private const RESET_WINDOW_MINUTES = 15;
    private const RESET_MAX_PER_EMAIL = 3;
    private const RESET_MAX_PER_IP = 10;

    private Utilisateur $utilisateurs;
    private HistoriqueAction $historique;

    public function __construct()
    {
        $this->utilisateurs = new Utilisateur();
        $this->historique = new HistoriqueAction();
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        $flashError = Auth::flash('error');
        \Flight::render('auth/register.php', [
            'errors' => $flashError !== null ? ['global' => $flashError] : [],
            'old' => [],
        ]);
    }

    public function register(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }
        Csrf::requireValid();

        $old = $this->oldInput();
        $errors = $this->validateRegister($old);

        if ($errors !== []) {
            $this->renderRegister($errors, $old);
            return;
        }

        if (!$this->utilisateurs->emailAvailableForChange($old['email'])) {
            $errors['global'] = "Impossible de créer le compte avec ces informations.";
            $this->renderRegister($errors, $old);
            return;
        }

        try {
            $userId = $this->utilisateurs->createUser([
                'nom' => $old['nom'],
                'prenom' => $old['prenom'],
                'email' => $old['email'],
                'mot_de_passe' => password_hash($old['mot_de_passe'], PASSWORD_DEFAULT),
                'role_nom' => 'UTILISATEUR',
            ]);

            $verificationToken = $this->utilisateurs->createEmailVerificationToken($userId);
            $link = RequestUrl::baseUrl() . '/verification-email?token=' . urlencode($verificationToken);
            error_log('[PaperShop] Lien de vérification email pour ' . $old['email'] . ' : ' . $link);

            Auth::flash('success', 'Inscription réussie. Vérifiez votre email pour activer votre compte (lien de démo dans les logs serveur).');
            \Flight::redirect('/login');
        } catch (Throwable $exception) {
            $errors['global'] = "Impossible de créer le compte pour le moment.";
            $this->renderRegister($errors, $old);
        }
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        \Flight::render('auth/login.php', [
            'errors' => [],
            'old' => ['email' => ''],
            'success' => Auth::flash('success'),
            'error' => Auth::flash('error'),
        ]);
    }

    public function login(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        Csrf::requireValid();

        $email = trim((string) \Flight::request()->data->email);
        $password = (string) \Flight::request()->data->mot_de_passe;
        $old = ['email' => $email];
        $errors = [];

        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir un email valide.';
        }

        if ($password === '') {
            $errors['mot_de_passe'] = 'Le mot de passe est obligatoire.';
        }

        if ($errors !== []) {
            $this->renderLogin($errors, $old);
            return;
        }

        $user = $this->utilisateurs->findByEmail($email);
        $genericError = 'Identifiants invalides ou compte indisponible.';

        if ($user !== null && $this->utilisateurs->isLocked($user)) {
            $this->logFailedLogin($user, 'compte_verrouille');
            $errors['global'] = $genericError;
            $this->renderLogin($errors, $old);
            return;
        }

        if ($user === null || !password_verify($password, (string) $user['mot_de_passe'])) {
            if ($user !== null) {
                $this->utilisateurs->recordFailedLogin((int) $user['id'], (int) ($user['login_attempts'] ?? 0));
            }
            $this->logFailedLogin($user, 'identifiants_invalides');
            $errors['global'] = $genericError;
            $this->renderLogin($errors, $old);
            return;
        }

        if ((int) ($user['actif'] ?? 0) !== 1) {
            $this->logFailedLogin($user, 'compte_inactif');
            $errors['global'] = $genericError;
            $this->renderLogin($errors, $old);
            return;
        }

        $this->utilisateurs->clearLoginAttempts((int) $user['id']);
        Auth::login($user);
        \Flight::redirect('/');
    }

    public function resendEmailVerification(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        Csrf::requireValid();

        $emailValue = \Flight::request()->data['email'] ?? null;
        if (!\is_string($emailValue)) {
            Auth::flash('error', 'Veuillez saisir un email valide.');
            \Flight::redirect('/login');
            return;
        }

        $email = trim($emailValue);
        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Auth::flash('error', 'Veuillez saisir un email valide.');
            \Flight::redirect('/login');
            return;
        }

        $user = $this->utilisateurs->findByEmail($email);
        if (
            $user !== null
            && (int) ($user['actif'] ?? 0) === 1
            && ($user['email_verifie_le'] ?? null) === null
        ) {
            $token = $this->utilisateurs->createEmailVerificationToken((int) $user['id']);
            $link = RequestUrl::baseUrl() . '/verification-email?token=' . urlencode($token);
            error_log('[PaperShop] Lien de vérification email (renvoi) pour ' . $email . ' : ' . $link);
        }

        Auth::flash(
            'success',
            'Si un compte actif non vérifié correspond à cette adresse, un nouveau lien est disponible dans les logs de démonstration.'
        );
        \Flight::redirect('/login');
    }

    public function logout(): void
    {
        Csrf::requireValid(true);
        Auth::logout();
        Auth::start();
        Auth::flash('success', 'Vous êtes déconnecté.');
        \Flight::redirect('/login');
    }

    public function showForgotPassword(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        $flashError = Auth::flash('error');
        \Flight::render('auth/forgot-password.php', [
            'errors' => $flashError !== null ? ['global' => $flashError] : [],
            'old' => ['email' => ''],
            'success' => Auth::flash('success'),
            'debugLink' => Auth::flash('debug_link'),
        ]);
    }

    public function forgotPassword(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }
        Csrf::requireValid();

        $email = trim((string) \Flight::request()->data->email);
        $old = ['email' => $email];
        $errors = [];

        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir un email valide.';
            \Flight::render('auth/forgot-password.php', [
                'errors' => $errors,
                'old' => $old,
                'success' => null,
                'debugLink' => null,
            ]);
            return;
        }

        $user = $this->utilisateurs->findByEmail($email);
        $ip = $this->clientIp();
        $limited = $this->utilisateurs->countRecentPasswordResetRequestsByEmail($email, self::RESET_WINDOW_MINUTES) >= self::RESET_MAX_PER_EMAIL
            || ($ip !== null && $this->utilisateurs->countRecentPasswordResetRequestsByIp($ip, self::RESET_WINDOW_MINUTES) >= self::RESET_MAX_PER_IP);

        if ($limited) {
            // Même message que pour une demande acceptée : on ne révèle pas l'état du compte.
            error_log('[PaperShop] Demande de réinitialisation limitée pour ' . $email);
        } else {
            $this->utilisateurs->recordPasswordResetRequest($email, $ip);

            if ($user !== null && (int) ($user['actif'] ?? 0) === 1) {
                $token = $this->utilisateurs->createPasswordResetToken((int) $user['id'], 10);
                $link = RequestUrl::baseUrl() . '/reset-password?token=' . urlencode($token);
                error_log('[PaperShop] Lien de réinitialisation pour ' . $email . ' : ' . $link);
                // Dev convenience: show link only in local/dev context.
                Auth::flash('debug_link', $link);
            }
        }

        Auth::flash('success', 'Si un compte correspond à cet email, un lien de réinitialisation a été envoyé.');
        \Flight::redirect('/mot-de-passe-oublie');
    }

    public function showResetPassword(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        $token = trim((string) (\Flight::request()->query->token ?? ''));
        $record = $token !== '' ? $this->utilisateurs->findValidPasswordResetToken($token) : null;

        $flashError = Auth::flash('error');
        \Flight::render('auth/reset-password.php', [
            'errors' => $flashError !== null ? ['global' => $flashError] : [],
            'token' => $token,
            'valid' => $record !== null,
            'success' => null,
        ]);
    }

    public function resetPassword(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }
        Csrf::requireValid();

        $token = trim((string) \Flight::request()->data->token);
        $password = (string) \Flight::request()->data->mot_de_passe;
        $confirmation = (string) \Flight::request()->data->mot_de_passe_confirmation;
        $record = $token !== '' ? $this->utilisateurs->findValidPasswordResetToken($token) : null;
        $errors = [];

        if ($record === null) {
            $errors['global'] = 'Ce lien de réinitialisation est invalide ou expiré.';
        }

        if (mb_strlen($password) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($confirmation === '' || $password !== $confirmation) {
            $errors['mot_de_passe_confirmation'] = 'La confirmation ne correspond pas au mot de passe.';
        }

        if ($errors !== []) {
            \Flight::render('auth/reset-password.php', [
                'errors' => $errors,
                'token' => $token,
                'valid' => $record !== null,
                'success' => null,
            ]);
            return;
        }

        $userId = (int) $record['utilisateur_id'];
        $this->utilisateurs->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        $this->utilisateurs->consumePasswordResetToken((int) $record['id']);
        $this->utilisateurs->clearLoginAttempts($userId);

        Auth::flash('success', 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.');
        \Flight::redirect('/login');
    }

    public function verifyEmail(): void
    {
        $token = trim((string) (\Flight::request()->query->token ?? ''));
        $record = $token !== '' ? $this->utilisateurs->findValidEmailVerificationToken($token) : null;

        if ($record === null) {
            Auth::start();
            Auth::flash('error', 'Lien de vérification invalide ou expiré.');
            \Flight::redirect('/login');
            return;
        }

        $userId = (int) $record['utilisateur_id'];
        $this->utilisateurs->markEmailVerified($userId);
        $this->utilisateurs->consumeEmailVerificationToken((int) $record['id']);

        $redirectTo = '/login';
        $currentUser = Auth::user();
        if ($currentUser !== null) {
            $redirectTo = '/';
            if ((int) ($currentUser['id'] ?? 0) === $userId) {
                $verifiedUser = $this->utilisateurs->findWithRole($userId);
                if ($verifiedUser !== null) {
                    Auth::login($verifiedUser);
                }
            }
        }

        Auth::start();
        Auth::flash('success', 'Adresse email vérifiée. Vous pouvez vous connecter.');
        \Flight::redirect($redirectTo);
    }

    public function confirmEmailChange(): void
    {
        $token = trim((string) (\Flight::request()->query->token ?? ''));
        try {
            $result = $token !== ''
                ? $this->utilisateurs->confirmEmailChange($token)
                : ['status' => 'invalid'];
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            Auth::start();
            Auth::flash('error', 'Impossible de confirmer cette adresse pour le moment. Veuillez réessayer.');
            \Flight::redirect(Auth::check() ? '/profil' : '/login');
            return;
        }

        if ($result['status'] !== 'confirmed') {
            $message = $result['status'] === 'conflict'
                ? 'Cette adresse email a déjà été utilisée. Demandez un nouveau lien avec une autre adresse.'
                : 'Ce lien de changement d’adresse est invalide ou expiré.';
            Auth::start();
            Auth::flash('error', $message);
            \Flight::redirect(Auth::check() ? '/profil' : '/login');
            return;
        }

        $userId = $result['utilisateur_id'];
        $currentUser = Auth::user();
        $redirectTo = '/login';
        if ($currentUser !== null) {
            $redirectTo = '/';
            if ((int) ($currentUser['id'] ?? 0) === $userId) {
                $updatedUser = $this->utilisateurs->findWithRole($userId);
                if ($updatedUser !== null) {
                    Auth::login($updatedUser);
                    $redirectTo = '/profil';
                }
            }
        }

        Auth::start();
        Auth::flash('success', 'Nouvelle adresse email confirmée et appliquée.');
        \Flight::redirect($redirectTo);
    }

    /**
     * @return array<string, string>
     */
    private function oldInput(): array
    {
        $request = \Flight::request()->data;

        return [
            'nom' => trim((string) $request->nom),
            'prenom' => trim((string) $request->prenom),
            'email' => trim((string) $request->email),
            'mot_de_passe' => (string) $request->mot_de_passe,
            'mot_de_passe_confirmation' => (string) $request->mot_de_passe_confirmation,
        ];
    }

    /**
     * @param array<string, string> $data
     * @return array<string, string>
     */
    private function validateRegister(array $data): array
    {
        $errors = [];

        if ($data['nom'] === '' || mb_strlen($data['nom']) < 2) {
            $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
        }

        if ($data['prenom'] !== '' && mb_strlen($data['prenom']) < 2) {
            $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($data['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom ne peut pas dépasser 100 caractères.';
        }

        if (
            $data['email'] === ''
            || mb_strlen($data['email']) > 150
            || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)
        ) {
            $errors['email'] = 'Veuillez saisir un email valide.';
        }

        if (mb_strlen($data['mot_de_passe']) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($data['mot_de_passe_confirmation'] === '') {
            $errors['mot_de_passe_confirmation'] = 'Veuillez confirmer le mot de passe.';
        } elseif ($data['mot_de_passe'] !== $data['mot_de_passe_confirmation']) {
            $errors['mot_de_passe_confirmation'] = 'La confirmation ne correspond pas au mot de passe.';
        }

        return $errors;
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderRegister(array $errors, array $old): void
    {
        unset($old['mot_de_passe'], $old['mot_de_passe_confirmation']);

        \Flight::render('auth/register.php', [
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderLogin(array $errors, array $old): void
    {
        \Flight::render('auth/login.php', [
            'errors' => $errors,
            'old' => $old,
            'success' => null,
            'error' => null,
        ]);
    }

    private function clientIp(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        return is_string($ip) && $ip !== '' ? $ip : null;
    }

    /**
     * @param array<string, mixed>|null $user
     */
    private function logFailedLogin(?array $user, string $reason): void
    {
        $this->historique->log(
            $user === null ? null : (int) $user['id'],
            'connexion_echouee',
            'utilisateurs',
            $user === null ? null : (int) $user['id'],
            ['raison' => $reason]
        );
    }
}
