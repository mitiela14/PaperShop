# PaperShop

Application de gestion pour papeterie (projet FlightPHP / PHP + SQLite).

## Prérequis

- PHP 8.1+ (avec extension `pdo_sqlite`)
- Composer
- SQLite3 (pour initialiser la base)

## Installation

```bash
composer install
```

## Initialiser la base de données

Créer le dossier de base puis charger le schéma et les données de test :

```bash
mkdir -p app/database
sqlite3 app/database/papergest.sqlite ".read schema.sql" ".read seed.sql"
```

> Important : exécuter `schema.sql` puis `seed.sql` dans la **même** commande `sqlite3` (le schéma ouvre une transaction et le seed se termine par `COMMIT`).

La base est créée dans `app/database/papergest.sqlite` (chemin configuré dans `app/config/config.php`).

## Lancer le projet

Option 1 (racine du projet) :

```bash
php -S localhost:8000
```

Option 2 (dossier `public/`) :

```bash
php -S localhost:8000 -t public
```

Puis ouvrir : http://localhost:8000

## Comptes de test

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@papershop.mg` | `Admin1234!` |
| Gestionnaire | `gestion@papershop.mg` | `Gestion1234!` |
| Utilisateur | `user@papershop.mg` | `User1234!` |
| Client | `client@papershop.mg` | `Client1234!` |

Les comptes créés via `/register` reçoivent le rôle `UTILISATEUR`.

Ces identifiants sont uniquement des comptes de démonstration locaux. Ils ne sont pas des secrets de production : l’environnement de production doit utiliser ses propres comptes avec des mots de passe uniques.

## Fonctionnalités déjà en place

- Authentification : inscription, connexion, déconnexion, mot de passe oublié/réinitialisation (token expirant après 10 minutes et à usage unique), vérification email (token), limitation des tentatives de connexion et des demandes de réinitialisation (3 par adresse e-mail et 10 par IP sur 15 minutes).
- Autorisation : rôles, protection des routes côté serveur, garde globale des routes authentifiées, pages 403/404.
- Navigation : menu principal partagé, fil d’Ariane, menu adapté au rôle.
- Catégories : liste/recherche/tri, création/modification, désactivation/suppression contrôlée.
- Produits : liste/recherche/filtres/tri, création/modification, activation/désactivation.
- Commandes : création, lignes de commande, validation/livraison/annulation et historique chronologique des changements de statut.
- Journal des actions sensibles : réservé aux administrateurs, avec filtres par action, utilisateur et date, et pagination.
- Utilisateurs (admin) : liste/recherche/filtres/tri, création/modification, activation/désactivation.
- Tableau de bord : période configurable, graphique du chiffre d'affaires, alertes de stock bas et de commandes en retard avec liens filtrés.
- Préférences utilisateur : langue française/anglaise et activation/désactivation des notifications, enregistrées côté serveur.
- Corbeille : restauration des éléments supprimés logiquement et purge définitive réservée aux administrateurs.

## Envoi des e-mails (démonstration)

Aucun serveur SMTP n'est configuré. En local, les liens de réinitialisation de mot de passe et de vérification d'adresse sont écrits dans les logs du serveur PHP (`error_log`) et un « lien de démo » est affiché directement dans la page concernée. Pour une mise en production, cet envoi simulé doit être remplacé par un transport SMTP.

## Notes

- Voir `EXPLICATIONS_REALISATIONS.md` pour le détail des choix techniques.

## Fonctions non terminées ou limites connues

| Élément | État |
|---|---|
| Envoi réel des e-mails | Non implémenté : liens reset/vérification/confirmation écrits dans les logs ou affichés en démonstration |
| Diffusion des notifications | Non implémentée : seule la préférence utilisateur `notifications_actives` est enregistrée |
| Traduction complète | Partielle : français/anglais disponibles surtout pour le menu et le tableau de bord |
| Suite de tests automatisés | Limitée : tests manuels et scripts SQLite isolés, pas de suite PHPUnit complète |
| Base de données de production | SQLite local : adapté au prototype, à remplacer par une base serveur pour une charge/installation réelle |
