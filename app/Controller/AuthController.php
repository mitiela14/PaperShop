<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Utilisateur;
use App\Support\Auth;
use Throwable;

class AuthController
{
    private Utilisateur $utilisateurs;

    public function __construct()
    {
        $this->utilisateurs = new Utilisateur();
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        \Flight::render('auth/register.php', [
            'errors' => [],
            'old' => [],
        ]);
    }

    public function register(): void
    {
        if (Auth::check()) {
            \Flight::redirect('/');
            return;
        }

        $old = $this->oldInput();
        $errors = $this->validateRegister($old);

        if ($errors !== []) {
            $this->renderRegister($errors, $old);
            return;
        }

        if ($this->utilisateurs->emailExists($old['email'])) {
            $errors['email'] = 'Cet email est déjà utilisé.';
            $this->renderRegister($errors, $old);
            return;
        }

        try {
            $this->utilisateurs->createUser([
                'nom' => $old['nom'],
                'prenom' => $old['prenom'],
                'email' => $old['email'],
                'mot_de_passe' => password_hash($old['mot_de_passe'], PASSWORD_DEFAULT),
                'role_nom' => 'UTILISATEUR',
            ]);

            Auth::flash('success', 'Inscription réussie. Vous pouvez maintenant vous connecter.');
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

        $email = trim((string) \Flight::request()->data->email);
        $password = (string) \Flight::request()->data->mot_de_passe;
        $old = ['email' => $email];
        $errors = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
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
        if ($user === null || !password_verify($password, (string) $user['mot_de_passe'])) {
            $errors['global'] = 'Email ou mot de passe incorrect.';
            $this->renderLogin($errors, $old);
            return;
        }

        if ((int) ($user['actif'] ?? 0) !== 1) {
            $errors['global'] = 'Ce compte est désactivé.';
            $this->renderLogin($errors, $old);
            return;
        }

        Auth::login($user);
        \Flight::redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        Auth::start();
        Auth::flash('success', 'Vous êtes déconnecté.');
        \Flight::redirect('/login');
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
        }

        if ($data['prenom'] !== '' && mb_strlen($data['prenom']) < 2) {
            $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        }

        if ($data['email'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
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
}
