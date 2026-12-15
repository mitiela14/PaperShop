# Explications des réalisations – PaperShop

Ce document résume ce qui a déjà été fait dans le projet, avec les raisons des choix. Il sert de support si on demande : « pourquoi ça ? », « pourquoi cette solution ? ».

## 1. Contexte du projet

- **Projet** : PaperShop / PaperGest, application de gestion pour papeterie.
- **Stack** : PHP + FlightPHP, vues PHP simples, base SQLite (`app/database/papergest.sqlite`), PDO.
- **Organisation** : code métier dans `app/` (controllers, models, views, support, config), point d’entrée `public/index.php` (et `index.php` racine pour lancement simple).

### Pourquoi cette structure ?
- Séparer l’affichage (`views`), la logique (`Controller`), l’accès aux données (`Models`) et les outils transverses (`Support`) rend le projet plus lisible et plus facile à maintenir.
- FlightPHP est léger et adapté à un petit projet scolaire : routes simples, rendu de vues, redirections, pas de framework lourd.
- SQLite évite d’installer un serveur de base de données séparé : pratique pour le développement local et les tests.

## 2. Base de données

### Ce qui a été fait
- Schéma SQL (`schema.sql`) avec les tables métier (rôles, utilisateurs, points de vente, catégories, produits, clients, etc.).
- Données initiales (`seed.sql`) : rôles et comptes de test.
- Bootstrap PDO (`app/config/bootstrap.php`) qui ouvre la base SQLite et active les clés étrangères (`PRAGMA foreign_keys = ON`).
- Création automatique (au démarrage) des tables/colonnes utiles à l’auth si elles manquent (tokens reset/vérification, colonnes de verrouillage/tentatives).

### Pourquoi ?
- Le schéma SQL versionné permet à toute l’équipe de recréer la même base.
- `PRAGMA foreign_keys = ON` est nécessaire avec SQLite pour que les contraintes de clé étrangère soient réellement appliquées.
- Les colonnes/tables d’auth ajoutées au bootstrap évitent de casser une base locale déjà existante pendant le développement.

## 3. Authentification

### Ce qui a été fait
- Inscription (`/register`) : validation serveur, email unique, mot de passe hashé, rôle par défaut `UTILISATEUR`.
- Connexion (`/login`) : vérification email/mot de passe, création de session.
- Déconnexion (`/logout`) : destruction de session.
- Mot de passe oublié (`/mot-de-passe-oublie`) : génération d’un token de réinitialisation.
- Réinitialisation (`/reset-password?token=...`) : nouveau mot de passe si token valide.
- Vérification email (`/verification-email?token=...`) : marque l’email comme vérifié.
- Limitation des tentatives de connexion : compteur + verrouillage temporaire.
- Pages/vues : `app/views/auth/login.php`, `register.php`, `forgot-password.php`, `reset-password.php`.

### Pourquoi une session PHP ?
- Simple à mettre en place avec FlightPHP/PHP natif.
- Suffisant pour une application web classique (pas besoin de JWT pour ce contexte).

### Pourquoi `password_hash()` / `password_verify()` ?
- On ne stocke jamais un mot de passe en clair.
- `password_hash()` utilise un algorithme sécurisé (bcrypt/algorithme par défaut PHP) avec sel géré automatiquement.
- `password_verify()` compare de façon sûre le mot de passe saisi au hash stocké.

### Pourquoi un message de connexion générique ?
- Éviter de donner une information utile à un attaquant (« cet email existe » / « mot de passe faux »).
- Le message reste volontairement neutre : identifiants invalides / compte indisponible.

### Pourquoi limiter les tentatives de connexion ?
- Réduit le risque de brute force (essais massifs de mots de passe).
- Après plusieurs échecs, le compte est temporairement verrouillé.

### Pourquoi des tokens pour reset / vérification email ?
- Le lien de reset doit être temporaire, unique et difficile à deviner.
- Le token envoyé dans l’URL n’est pas stocké en clair : on stocke un hash (`hash('sha256', $token)`).
- Le token a une expiration et est marqué comme utilisé (`utilise_le` / `verifie_le`) pour empêcher la réutilisation.

### Pourquoi les liens sont écrits dans les logs (et pas envoyés par email) ?
- Le projet n’a pas encore de configuration SMTP/service mail.
- En développement local, le log permet de tester le flux complet sans dépendance externe.
- La page « mot de passe oublié » peut afficher le lien de démo en local pour faciliter le test.

### Accès avant vérification de l'adresse email
- La connexion et la consultation restent possibles, mais les actions de création, modification et suppression sont refusées jusqu'à la vérification.
- Les comptes existants dont `email_verifie_le` est vide restent en lecture seule ; aucun compte n'est marqué vérifié automatiquement.
- La déconnexion et le parcours de renvoi du lien restent disponibles.

### Changement d'adresse email
- Une demande depuis le profil (ou par un administrateur) conserve l'adresse actuelle et crée une demande temporaire pour la nouvelle adresse.
- Le lien de confirmation expire après 48 heures, son token est stocké sous forme de hash et une nouvelle demande invalide le lien précédent.
- Seule la confirmation applique la nouvelle adresse et la marque comme vérifiée. Les adresses déjà utilisées ou réservées par une demande en attente sont refusées.
- Comme pour les autres liens de démonstration, le lien de confirmation est consigné dans les logs serveur; aucun email SMTP n'est envoyé.

## 4. Autorisation (droits d’accès)

### Ce qui a été fait
- Rôles utilisés : `ADMINISTRATEUR`, `GESTIONNAIRE`, `UTILISATEUR`, `CLIENT`.
- `App\Support\Auth` : helpers `check()`, `role()`, `hasRole()`, `requireLogin()`, `requireRole()`.
- Contrôles dans les contrôleurs (ex. catégories, produits, admin utilisateurs).
- Garde globale dans `app/config/bootstrap.php` (`$router->before('/*', ...)`) :
  - routes publiques autorisées (login/register/reset/verification/accueil) ;
  - toutes les autres routes nécessitent une connexion ;
  - zone `/admin/*` réservée aux administrateurs ;
  - session vérifiée en base (compte désactivé/supprimé => déconnexion) ;
  - rôle session resynchronisé depuis la base.
- Page 403 personnalisée (`app/views/errors/403.php`) et 404 (`app/views/errors/404.php`).
- `/test-pdo` réservé à l’administrateur.

### Pourquoi une garde globale + des contrôles dans les contrôleurs ?
- La garde globale évite d’oublier une nouvelle route non protégée (sécurité par défaut).
- Les contrôles par contrôleur/action donnent le bon niveau de droit (ex. lecture vs gestion).
- C’est une double sécurité (defense in depth).

### Pourquoi vérifier le rôle en base à chaque requête ?
- Le rôle ou l’état du compte peut changer après la connexion (désactivation, changement de rôle).
- La session seule ne suffit pas : la base reste la source de vérité.

### Pourquoi ne pas accepter le rôle depuis le formulaire d’inscription ?
- Sinon un utilisateur pourrait s’auto-attribuer un rôle ADMINISTRATEUR.
- Le rôle est fixé côté serveur (`UTILISATEUR`) lors de l’inscription publique.

### Pourquoi restreindre `/test-pdo` ?
- C’est un endpoint de diagnostic technique.
- Il ne doit pas exposer d’informations internes (structure/état DB) aux utilisateurs non autorisés.

## 5. Navigation

### Ce qui a été fait
- Menu principal partagé : `app/views/partials/nav.php`.
- Fil d’Ariane partagé : `app/views/partials/breadcrumbs.php`.
- Intégration sur les écrans catégories, produits, utilisateurs admin, vues clients, accueil, pages d’erreur.
- Menu adapté selon le rôle connecté.

### Pourquoi ?
- Éviter de dupliquer la navigation dans chaque vue.
- Donner un repère clair à l’utilisateur (où il est, où il peut aller).
- Ne pas afficher des liens inutiles/interdits selon le rôle.

### Point d’attention
- Les vues `clients` existent, mais le module client n’est pas encore branché complètement dans les routes/contrôleur. Les liens clients ne sont donc pas exposés dans le menu principal.

### Langue de l’interface
- Le profil propose le choix entre français et anglais ; la langue est enregistrée dans `preferences_utilisateur`.
- Les libellés principaux du menu partagé et du tableau de bord suivent cette préférence. Sans préférence existante, l’interface utilise le français.
- Le profil permet également d’activer ou de désactiver la préférence `notifications_actives`. Le choix est enregistré par utilisateur ; l’application ne dispose pas encore d’un système de diffusion de notifications.

## 6. CRUD / fonctionnalités métier déjà en place

### Ce qui a été fait
- **Catégories** : liste + recherche/filtre/tri, création, modification, suppression (avec contrôle), gestion par rôle.
- **Produits** : liste + recherche/filtres/tri, création, modification, activation/désactivation, historique de prix lors des changements de prix.
- **Utilisateurs (admin)** : liste + recherche/filtres/tri, création, modification, activation/désactivation, protections (pas se désactiver soi-même, pas supprimer le dernier admin actif).
- **Accueil** : page d’accueil avec actions selon connexion/rôle.

### Pourquoi ces choix ?
- Les listes avec recherche/filtre/tri facilitent l’usage quand les données grandissent.
- Les validations côté serveur sont indispensables même si l’interface aide déjà l’utilisateur.
- Les confirmations avant action destructive réduisent les erreurs de clic.

## 7. Suppression (logique / définitive / journalisation)

### Ce qui a été fait
- **Suppression logique (désactivation/réactivation)** :
  - catégories : bouton Désactiver/Réactiver ;
  - produits : désactiver/réactiver ;
  - utilisateurs : désactiver/réactiver.
- **Suppression définitive** :
  - conservée pour les catégories seulement quand c’est pertinent ;
  - bloquée si la catégorie est liée à des produits (contrôle des données liées).
- **Journalisation** :
  - table `historique_actions` (table AuditLog du suivi), créée dans le schéma et au démarrage pour les bases existantes ;
  - `App\Models\HistoriqueAction` enregistre l’utilisateur, l’action, la table et l’enregistrement concernés, les détails JSON filtrés pour exclure récursivement les champs d’e-mail, de mot de passe, de jeton, de secret, CSRF et d’autorisation, ainsi que la date ;
  - les échecs de connexion sont enregistrés pour les identifiants invalides, les comptes verrouillés et les comptes inactifs ; seuls un motif générique et l’identifiant du compte connu sont conservés, jamais le mot de passe ni l’adresse saisie ;
  - les changements de rôle par un administrateur enregistrent les rôles précédent et nouveau, dans la même transaction que la modification du compte ;
  - suppressions logiques de catégories, produits et utilisateurs, ainsi que la suppression définitive des catégories, sont enregistrées après l’opération ;
  - les journaux d’activation et de suppression d’un utilisateur ne conservent pas son adresse e-mail ;
  - l’écran `/admin/journal` est protégé par le rôle administrateur, accessible depuis sa navigation, paginé par 25 événements et filtrable par action, utilisateur (y compris les événements sans compte identifié) et période ; les détails internes ne sont pas affichés.
- **Sécurité** :
  - contrôles de rôle côté serveur ;
  - garde globale d’authentification.

### Pourquoi privilégier la suppression logique ?
- Évite de perdre des données utiles à l’historique.
- Permet de réactiver un élément sans le recréer.
- Réduit les problèmes de références avec d’autres tables (commandes, produits, mouvements, etc.).

### Pourquoi garder une suppression définitive limitée ?
- Utile pour nettoyer une donnée vraiment inutile (ex. catégorie jamais utilisée).
- Mais elle doit être bloquée quand des données liées existent, sinon on casse l’intégrité métier.

### Pourquoi journaliser les actions ?
- Permet de savoir qui a fait quoi (traçabilité).
- Utile en cas d’erreur ou de contrôle.

## 8. Fichiers importants à connaître

- `app/config/bootstrap.php` : démarrage app, PDO, session, garde globale, handlers 403/404.
- `app/config/routes.php` : déclaration des routes.
- `app/Support/Auth.php` : session/authentification/autorisation.
- `app/Controller/AuthController.php` : inscription, connexion, reset, vérification email.
- `app/Models/Utilisateur.php` : requêtes utilisateurs + tokens + tentatives.
- `app/Controller/CategorieController.php` / `ProduitController.php` / `UtilisateurAdminController.php` : logique métier.
- `app/views/partials/nav.php` et `breadcrumbs.php` : navigation commune.
- `schema.sql` / `seed.sql` : structure et données de départ.
- `todo.txt` : checklist des besoins du PDF.
- `Flightphp-Avancement-20260712.md` : suivi d’avancement.

## 9. Comment tester rapidement

```bash
mkdir -p app/database
sqlite3 app/database/papergest.sqlite ".read schema.sql" ".read seed.sql"
php -S localhost:8000
```

Comptes de test (seed) :
- `admin@papershop.mg` / `Admin1234!`
- `gestion@papershop.mg` / `Gestion1234!`
- `user@papershop.mg` / `User1234!`
- `client@papershop.mg` / `Client1234!`

Tests utiles :
- se connecter avec un mauvais mot de passe -> message générique ;
- répéter les échecs -> verrouillage temporaire ;
- demander un reset -> lien généré dans les logs (et affiché en local) ;
- ouvrir un lien reset/verification valide puis expiré/utilisé ;
- accéder à `/admin/utilisateurs` avec un non-admin -> 403 ;
- essayer de supprimer une catégorie liée à des produits -> suppression bloquée.

## 10. Limites connues / reste à faire

- Pas d’envoi réel d’email (SMTP/service) : liens reset/vérification loggés.
- Pas de contrôle de propriété des données (cas « un utilisateur accède à l’ID d’un autre ») car les entités concernées ne sont pas encore toutes modélisées dans ce flux.
- Pas d’API protégée (pas d’API métier exposée pour l’instant).
- Module clients : vues présentes mais routes/contrôleur/modèle à brancher complètement.
- Certaines parties du PDF restent à faire (tableau de bord, pagination générale, profil utilisateur, notifications globales, etc.).
- La config sensible n’est pas encore externalisée via `.env`/variables d’environnement.
