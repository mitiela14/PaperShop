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
| Adresse du dépôt Git | https://github.com/mitiela14/PaperShop |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 2026-12-07 |
| 2 | Environnement installé | Terminé | 2026-12-07 |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-07 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-07 |
| 5 | Modèle de données et base SQLite | À faire | … |
| 6 | Première entité de bout en bout (clients) | À faire | … |
| 7 | Authentification et rôles | À faire | … |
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

Le navigateur envoie une requête HTTP vers `index.php` à la racine (point d'entrée, avec un accès aussi possible via `public/index.php`). Le bootstrap charge l'autoloader Composer, la config et les routes, puis Flight fait correspondre l'URL (`/`) à la route définie dans `app/config/routes.php`. La route appelle `HomeController::index()` qui rend la vue `app/views/welcome.php` et renvoie la réponse HTML.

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
| Comment stocker un mot de passe en sécurité ? | On ne garde jamais un mot de passe en clair. On le transforme avec un hash prévu pour ça (bcrypt, scrypt ou Argon2), avec un sel ajouté automatiquement. En PHP, on utilise `password_hash()` pour l’enregistrer et `password_verify()` pour vérifier à la connexion. On évite MD5 ou SHA-1, parce que c’est trop facile à casser. | OWASP Password Storage Cheat Sheet — https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html ; PHP — https://www.php.net/manual/fr/function.password-hash.php |
| Session ou jeton : quelle différence ? | Avec une session, le serveur garde les infos de connexion et le navigateur garde juste un identifiant dans un cookie. Avec un jeton (JWT), c’est le client qui l’envoie à chaque requête. Pour une appli web PHP, la session est plus simple car on peut la supprimer côté serveur. Le jeton est surtout utile pour les API. | MDN Sessions — https://developer.mozilla.org/fr/docs/Web/HTTP/Guides/Session ; RFC 7519 (JWT) — https://www.rfc-editor.org/rfc/rfc7519 |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ? | L’authentification, c’est vérifier qui se connecte (login/mot de passe). L’autorisation, c’est voir ce qu’il a le droit de faire selon son rôle. On doit vérifier ça côté serveur sur chaque page ou action importante, pas seulement cacher des boutons. | OWASP Authorization Cheat Sheet — https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html ; MDN Auth — https://developer.mozilla.org/fr/docs/Web/Security/Authentication |
| Que désigne une route ? Comment traiter une adresse inexistante ? | Une route relie une URL (et une méthode comme GET/POST) au code à exécuter. Par exemple, `/clients` peut afficher la liste des clients. Si l’adresse n’existe pas, on renvoie une page 404 claire pour dire que la page n’a pas été trouvée. | FlightPHP Routing — https://docs.flightphp.com/learn/routing ; MDN HTTP 404 — https://developer.mozilla.org/fr/docs/Web/HTTP/Reference/Status/404 |
| Pagination côté client ou côté serveur ? | Côté client, on charge tout puis on découpe dans le navigateur : simple, mais lourd quand il y a beaucoup de données. Côté serveur, on récupère seulement une page à la fois avec `LIMIT` et `OFFSET` en SQL. Pour notre projet, la pagination côté serveur est plus adaptée. | MDN — https://developer.mozilla.org/en-US/docs/Web/API/Document_Object_Model/Examples#pagination ; PostgreSQL LIMIT/OFFSET — https://www.postgresql.org/docs/current/queries-limit.html |
| Où valider les données ? Comment éviter le double envoi ? | On valide surtout côté serveur (champs obligatoires, format, taille), car le navigateur peut être contourné. La validation côté client aide juste l’utilisateur. Pour éviter le double envoi, on peut désactiver le bouton après le clic ou utiliser le principe Post/Redirect/Get avec un jeton. | OWASP Input Validation Cheat Sheet — https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html ; OWASP CSRF/Double submit patterns — https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html |
| Suppression logique ou définitive ? Que devient une donnée liée ? | La suppression définitive enlève vraiment la donnée de la base. La suppression logique la garde mais la marque comme inactive (`deleted_at`), ce qui est plus sûr pour l’historique. Si la donnée est liée (ex. un client avec des commandes), il faut décider : bloquer, supprimer en cascade, ou passer par une suppression logique. | OWASP Database Security — https://cheatsheetseries.owasp.org/cheatsheets/Database_Security_Cheat_Sheet.html ; SQLite Foreign Keys — https://www.sqlite.org/foreignkeys.html |

---

## Étape 5 : Modèle de données et base SQLite

- [ ] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ] Fichier `schema.sql` écrit
- [ ] Fichier `seed.sql` avec des données de démonstration
- [ ] Base SQLite créée à partir des scripts
- [ ] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-07 | 1h30 | Organisation du binôme, vérification de l'environnement (PHP/Composer/SQLite), initialisation du projet FlightPHP vierge et premier Hello fonctionnel | Lire le cahier des charges et commencer le modèle de données | Aucun |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Création du dépôt, configuration Git, installation/vérification de l'environnement, initialisation FlightPHP |
| Membre 2 | Choix du contexte (papeterie), vérification du fonctionnement local, relecture de la structure du projet |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
