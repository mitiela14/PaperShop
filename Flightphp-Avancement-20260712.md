# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | mitiela14 |
| ETU 1 (numéro étudiant du membre 1) | ETU004226 |
| Membre 2 (nom, prénom) | nyandomm6-crypto |
| ETU 2 (numéro étudiant du membre 2) | ETU004147 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet | PaperShop |
| Adresse du dépôt Git | https://github.com/mitiela14/PaperShop.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 2026-12-07 |
| 2 | Environnement installé | Terminé | 2026-12-07 |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-07 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-07 |
| 5 | Modèle de données et base SQLite | En cours | 2026-12-07 |
| 6 | Première entité de bout en bout (clients) | En cours | 2026-12-07 |
| 7 | Authentification et rôles | En cours | 2026-12-07 |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** ETU004226 a créé le dépôt GitHub et la structure initiale ; ETU004147 a confirmé le contexte (papeterie) et les règles de travail.

**Difficultés rencontrées :** Mise en place du dépôt partagé et vérification des accès pour les deux membres.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.1.2)
- [x] Composer installé (version : 2.11.3)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Composer n'était pas installé globalement sur la machine ; installation de Composer (version 2.11.3) puis vérification avec `composer --version`. L'extension `pdo_sqlite` était déjà présente.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête HTTP vers `index.php` à la racine (point d'entrée, avec `public/index.php` aussi possible selon le serveur). Le bootstrap charge l'autoloader Composer, la config et les routes, puis Flight fait correspondre l'URL (`/`) à la route définie dans `app/config/routes.php`. La route appelle `HomeController::index()` qui rend la vue `app/views/welcome.php` et renvoie la réponse HTML.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Fonctionnalités | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Consulter l'accueil | ✓ | ✓ | ✓ | ✓ |
| S'inscrire | ✓ | - | - | - |
| Se connecter | ✓ | ✓ | ✓ | ✓ |
| Consulter les clients | - | ✓ | ✓ | ✓ |
| Ajouter un client | - | ✓ | ✓ | ✓ |
| Modifier un client | - | ✓ | ✓ | ✓ |
| Supprimer un client | - | - | ✓ | ✓ |
| Consulter les produits | ✓ | ✓ | ✓ | ✓ |
| Gérer les produits | - | - | ✓ | ✓ |
| Créer une commande | - | ✓ | ✓ | ✓ |
| Consulter les commandes | - | ✓ | ✓ | ✓ |
| Annuler une commande | - | - | ✓ | ✓ |
| Consulter le tableau de bord | - | - | ✓ | ✓ |
| Gérer les utilisateurs | - | - | - | ✓ |
| Gérer les rôles | - | - | - | ✓ |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Entités principales : `roles`, `utilisateurs` (clients + comptes), `points_vente`, `categories`, `produits`, `commandes`, `details_commandes`, puis les tables de stock/promo (`mouvements_stock`, `inventaires`, `promotions`, historiques). Chaque table utilise une clé primaire `id` auto-incrémentée et des clés étrangères vers les tables liées (ex. `utilisateurs.role_id`, `produits.categorie_id`, `commandes.client_id`).

Choix importants : contraintes `UNIQUE` (email, référence produit, numéro commande...), contrôles `CHECK` (prix/quantités >= 0, statuts autorisés), et champs `actif` pour une suppression logique sur plusieurs entités (utilisateurs, produits, catégories, points de vente).

**Difficultés rencontrées :** Adapter le schéma fourni pour le contexte papeterie et bien distinguer les rôles (admin/gestionnaire/utilisateur/client) sans casser les relations entre tables.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 2026-12-07 | ETU 2 |
| Pagination | [x] | 2026-12-08 | ETU 2 |
| Détail | [x] | 2026-12-08 | ETU 2 |
| Page 404 pour un identifiant inexistant | [x] | 2026-12-07 | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | 2026-12-08 | ETU 2 |
| Modification | [x] | 2026-12-08 | ETU 2 |
| Suppression avec confirmation | [x] | 2026-12-08 | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 2026-12-07 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 2026-12-07 | ETU 1 |
| Déconnexion | [x] | 2026-12-07 | ETU 1 |
| Protection des pages selon le rôle | [x] | 2026-12-07 | ETU 1 |
| Contrôle des droits sur chaque route | [x] | 2026-12-07 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

- Route admin protégée côté serveur (`/admin/*` + contrôleur). Un utilisateur non admin reçoit 403.
- Routes applicatives protégées par garde globale (redirection login si non connecté) + contrôles de rôle dans les contrôleurs.
- `/test-pdo` réservé ADMINISTRATEUR (plus exposé publiquement).
- À compléter : test manuel “changer l'id dans l'URL” quand les fiches détail/édition par propriétaire seront en place.

---

## Étape 8 : Maquettes et retours visuels

- [x] Navigation principale partagée + fil d'Ariane sur les écrans catégories/produits/utilisateurs/clients (vue)
- [x] Menu adapté selon le rôle


- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-07 | 1h30 | Organisation du binôme, vérification de l'environnement (PHP/Composer/SQLite), initialisation du projet FlightPHP vierge et premier Hello fonctionnel | Lire le cahier des charges et commencer le modèle de données | Aucun |
| 2026-12-07 | 2h00 | Lecture du cahier des charges, définition des rôles, début des pistes de recherche et mise en place du suivi | Finaliser le modèle de données et la base SQLite | Aucun |
| 2026-12-07 | 2h30 | Mise en place du modèle de données (`schema.sql`, `seed.sql`), connexion PDO SQLite, premiers modèles et CRUD catégories | Continuer les écrans clients et l'authentification | Adaptation du schéma au contexte papeterie |
| 2026-12-07 | 2h00 | Ajout des vues clients (liste/détail/formulaire), validation serveur côté client, mise en place de l'authentification (inscription/connexion/déconnexion) et protection des routes par rôle | Tester les parcours et finaliser l'entité clients de bout en bout | Vérifier le flux session + rôles sur toutes les routes |
| 2026-12-07 | 1h30 | Finalisation auth : mot de passe oublié/réinitialisation (token hashé, expiration, usage unique), vérification email par token, limitation tentatives de connexion, messages non révélateurs | Tester les flux auth complets et brancher l'envoi email réel | Liens de reset/vérification loggés en local (pas d'envoi SMTP) |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Création du dépôt, configuration Git, installation/vérification de l'environnement, initialisation FlightPHP,  rôles/droits, pistes de recherche, vues clients + validation serveur, authentification et contrôle d'accès par rôle |
| Membre 2 | Choix du contexte (papeterie), vérification du fonctionnement local, base SQLite (schéma/seed), modèles, CRUD catégories|

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
