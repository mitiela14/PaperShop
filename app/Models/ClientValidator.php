<?php

declare(strict_types=1);

namespace App\Models;

class ClientValidator
{
    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function validate(array $data): array
    {
        $errors = [];

        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));
        $adresse = trim((string) ($data['adresse'] ?? ''));

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) < 2) {
            $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        }

        if ($prenom !== '' && mb_strlen($prenom) < 2) {
            $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        }

        if ($email === '') {
            $errors['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'email n'est pas valide.";
        }

        if ($telephone !== '' && !preg_match('/^[0-9 +().-]{8,20}$/', $telephone)) {
            $errors['telephone'] = 'Le numéro de téléphone n\'est pas valide.';
        }

        if ($adresse !== '' && mb_strlen($adresse) < 5) {
            $errors['adresse'] = "L'adresse est trop courte.";
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function normalize(array $data): array
    {
        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'adresse' => trim((string) ($data['adresse'] ?? '')),
        ];
    }
}
