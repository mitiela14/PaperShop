<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Utilisateur;
use App\Models\PreferenceUtilisateur;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\RequestUrl;
use InvalidArgumentException;
use PDOException;

class ProfilController
{
    private Utilisateur $utilisateurs;
    private PreferenceUtilisateur $preferences;

    public function __construct()
    {
        $this->utilisateurs = new Utilisateur();
        $this->preferences = new PreferenceUtilisateur();
    }

    public function show(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
        $user = Auth::user();
        if ($user === null) {
            \Flight::redirect('/login');
            return;
        }

        $fresh = $this->utilisateurs->findWithRole((int) $user['id']);
        if ($fresh === null) {
            Auth::logout();
            \Flight::redirect('/login');
            return;
        }
        unset($fresh['mot_de_passe']);
        // Rôle affiché uniquement (lecture), jamais modifiable via ce contrôleur.
        $fresh['role_nom'] = (string) ($user['role_nom'] ?? $fresh['role_nom'] ?? '');

        \Flight::render('profil/show.php', [
            'user' => $fresh,
            'language' => $this->preferences->languageForUser((int) $user['id']),
            'notificationsEnabled' => $this->preferences->notificationsEnabledForUser((int) $user['id']),
            'pendingEmailChange' => $this->utilisateurs->pendingEmailChangeForUser((int) $user['id']),
            'profileErrors' => [],
            'passwordErrors' => [],
            'profileOld' => [
                'nom' => (string) ($fresh['nom'] ?? ''),
                'email' => (string) ($fresh['email'] ?? ''),
            ],
            'success' => Auth::flash('success'),
            'error' => Auth::flash('error'),
        ]);
    }

    public function updateProfile(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
        Csrf::requireValid();
        $user = Auth::user();
        if ($user === null) {
            \Flight::redirect('/login');
            return;
        }
        $userId = (int) $user['id'];
        $fresh = $this->utilisateurs->findWithRole($userId);
        if ($fresh === null) {
            Auth::logout();
            \Flight::redirect('/login');
            return;
        }
        unset($fresh['mot_de_passe']);
        $fresh['role_nom'] = (string) ($user['role_nom'] ?? $fresh['role_nom'] ?? '');

        // Whitelist stricte : seuls nom et email sont acceptés. Tout autre champ (role, role_id, actif, etc.) est ignoré.
        $nom = trim((string) (\Flight::request()->data->nom ?? ''));
        $email = trim((string) (\Flight::request()->data->email ?? ''));
        $currentEmail = (string) ($fresh['email'] ?? '');
        $emailChanged = $email !== $currentEmail;

        $errors = $this->validateProfile($nom, $email, $userId, $currentEmail);

        if ($errors !== []) {
            \Flight::render('profil/show.php', [
                'user' => $fresh,
                'language' => $this->preferences->languageForUser($userId),
                'notificationsEnabled' => $this->preferences->notificationsEnabledForUser($userId),
                'pendingEmailChange' => $this->utilisateurs->pendingEmailChangeForUser($userId),
                'profileErrors' => $errors,
                'passwordErrors' => [],
                'profileOld' => ['nom' => $nom, 'email' => $email],
                'success' => null,
            ]);
            return;
        }

        $changes = [
            'nom' => $nom,
            'date_modification' => date('Y-m-d H:i:s'),
        ];
        if ($this->utilisateurs->supportsPrenom()) {
            $changes['prenom'] = null;
        }

        try {
            $token = $this->utilisateurs->updateWithEmailChange(
                $userId,
                $changes,
                $emailChanged ? $email : null
            );
        } catch (InvalidArgumentException $exception) {
            $errors['email'] = $exception->getMessage();
            \Flight::render('profil/show.php', [
                'user' => $fresh,
                'language' => $this->preferences->languageForUser($userId),
                'notificationsEnabled' => $this->preferences->notificationsEnabledForUser($userId),
                'pendingEmailChange' => $this->utilisateurs->pendingEmailChangeForUser($userId),
                'profileErrors' => $errors,
                'passwordErrors' => [],
                'profileOld' => ['nom' => $nom, 'email' => $email],
                'success' => null,
            ]);
            return;
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            $errors['global'] = 'Impossible de mettre à jour le profil. Veuillez réessayer.';
            \Flight::render('profil/show.php', [
                'user' => $fresh,
                'language' => $this->preferences->languageForUser($userId),
                'notificationsEnabled' => $this->preferences->notificationsEnabledForUser($userId),
                'pendingEmailChange' => $this->utilisateurs->pendingEmailChangeForUser($userId),
                'profileErrors' => $errors,
                'passwordErrors' => [],
                'profileOld' => ['nom' => $nom, 'email' => $email],
                'success' => null,
            ]);
            return;
        }

        $updated = $this->utilisateurs->findWithRole($userId);
        if ($updated === null) {
            Auth::logout();
            \Flight::redirect('/login');
            return;
        }
        Auth::login($updated);

        if ($token !== null) {
            $link = RequestUrl::baseUrl() . '/verification-changement-email?token=' . urlencode($token);
            error_log('[PaperShop] Lien de confirmation du changement email pour ' . $email . ' : ' . $link);
            Auth::flash(
                'success',
                'Profil mis à jour. L’adresse actuelle reste active jusqu’à la confirmation du nouveau lien (lien de démo dans les logs serveur).'
            );
        } elseif ($this->utilisateurs->pendingEmailChangeForUser($userId) !== null) {
            Auth::flash('success', 'Profil mis à jour. Le changement d’adresse reste en attente de confirmation.');
        } else {
            Auth::flash('success', 'Profil mis à jour.');
        }
        \Flight::redirect('/profil');
    }

    public function updatePassword(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
        Csrf::requireValid();
        $user = Auth::user();
        if ($user === null) {
            \Flight::redirect('/login');
            return;
        }
        $userId = (int) $user['id'];

        $currentPassword = (string) (\Flight::request()->data->current_password ?? '');
        $newPassword = (string) (\Flight::request()->data->new_password ?? '');
        $newPasswordConfirm = (string) (\Flight::request()->data->new_password_confirmation ?? '');

        $errors = [];
        $fresh = $this->utilisateurs->findWithRole($userId);
        if ($fresh === null) {
            Auth::logout();
            \Flight::redirect('/login');
            return;
        }
        unset($fresh['mot_de_passe']);
        $fresh['role_nom'] = (string) ($user['role_nom'] ?? $fresh['role_nom'] ?? '');

        if ($currentPassword === '' || !password_verify($currentPassword, (string) ($fresh['mot_de_passe'] ?? ''))) {
            $errors['current_password'] = 'Mot de passe actuel incorrect.';
        }
        if (mb_strlen($newPassword) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($newPasswordConfirm === '' || $newPassword !== $newPasswordConfirm) {
            $errors['new_password_confirmation'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }

        if ($errors !== []) {
            \Flight::render('profil/show.php', [
                'user' => $fresh,
                'language' => $this->preferences->languageForUser($userId),
                'notificationsEnabled' => $this->preferences->notificationsEnabledForUser($userId),
                'pendingEmailChange' => $this->utilisateurs->pendingEmailChangeForUser($userId),
                'profileErrors' => [],
                'passwordErrors' => $errors,
                'profileOld' => [
                    'nom' => (string) ($fresh['nom'] ?? ''),
                    'email' => (string) ($fresh['email'] ?? ''),
                ],
                'success' => null,
            ]);
            return;
        }

        $this->utilisateurs->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        Auth::flash('success', 'Mot de passe modifié.');
        \Flight::redirect('/profil');
    }

    public function updateLanguage(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
        Csrf::requireValid();
        $userId = Auth::id();
        $language = \Flight::request()->data['langue'] ?? null;

        if ($userId === null || !\is_string($language) || !\in_array($language, ['fr', 'en'], true)) {
            Auth::flash('error', 'La langue sélectionnée est invalide.');
            \Flight::redirect('/profil');
            return;
        }

        $this->preferences->saveLanguage($userId, $language);
        Auth::flash('success', $language === 'en' ? 'Language preference saved.' : 'Préférence de langue enregistrée.');
        \Flight::redirect('/profil');
    }

    public function updateNotifications(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
        Csrf::requireValid();
        $userId = Auth::id();
        $enabled = \Flight::request()->data['notifications_actives'] ?? null;

        if ($userId === null || !\is_string($enabled) || !\in_array($enabled, ['0', '1'], true)) {
            Auth::flash('error', 'Le réglage des notifications est invalide.');
            \Flight::redirect('/profil');
            return;
        }

        $this->preferences->saveNotificationsEnabled($userId, $enabled === '1');
        $language = $this->preferences->languageForUser($userId);
        Auth::flash(
            'success',
            $language === 'en'
                ? 'Notification preference saved.'
                : 'Préférence de notifications enregistrée.'
        );
        \Flight::redirect('/profil');
    }

    /**
     * @return array<string, string>
     */
    private function validateProfile(string $nom, string $email, int $userId, string $currentEmail): array
    {
        $errors = [];

        if ($nom === '' || mb_strlen($nom) < 2) {
            $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
        }

        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir une adresse email valide.';
        } elseif ($email !== $currentEmail) {
            if (!$this->utilisateurs->emailAvailableForChange($email, $userId)) {
                $errors['email'] = 'Cette adresse email est déjà utilisée ou en attente de confirmation.';
            }
        }

        return $errors;
    }
}
