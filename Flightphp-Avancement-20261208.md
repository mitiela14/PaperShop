# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | mitiela14 |
| ETU 1 (numéro étudiant du membre 1) | ETU004226 |
| Membre 2 (user git) | nyandomm6-crypto |
| ETU 2 (numéro étudiant du membre 2) | ETU004147 |
| Contexte choisi (gargote, papeterie, autre) | … |
| Nom du projet | PaperShop |
| Adresse du dépôt Git | https://github.com/mitiela14/PaperShop.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | x |
| 2 | Commandes et lignes de commande | Terminé | 2026-12-08 |
| 3 | Tri, recherche et filtres | Terminé | 2026-12-09 |
| 4 | Formulaires complets | Terminé | 2026-12-08 |
| 5 | Suppression logique et suppression définitive | Terminé | 2026-12-08 |
| 6 | Tableau de bord | En cours | … |
| 7 | Profil et paramètres | Terminé | 2026-12-08 |
| 8 | Navigation et retours à l'utilisateur |Terminé| 2026-12-07 |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-07 | ETU 2 |
| Liste des produits avec leur catégorie | [x] | 2026-12-07 | ETU 2 |
| Détail d'un produit | [x] | 2026-12-07 | ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 2026-12-08 | ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 2026-12-08 | ETU 1 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

…

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 2026-12-07 | Les deux |
| Création d'une commande avec plusieurs lignes | [x] | 2026-12-08 | Les deux |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 2026-12-08 | Les deux |
| Total de la commande recalculé à chaque modification des lignes | [x] | 2026-12-08 | Les deux |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 2026-12-08 | Les deux |
| Liste et détail d'une commande avec le client et les lignes | [x] | 2026-12-08 | Les deux |
| Un utilisateur ne modifie que ses propres commandes | [x] | 2026-12-08 | Les deux |
| Annulation d'une commande par le gestionnaire | [x] | 2026-12-08 | Les deux |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

- Le sous-total d'une ligne est `quantité × prix unitaire` ; le total de la commande est la somme des sous-totaux, recalculée après chaque modification des lignes.
- Le prix unitaire du produit est copié dans la ligne au moment où elle est ajoutée à la commande.
- Cette copie préserve le prix historique si le prix du produit change ensuite ; le total net est le total moins la réduction, avec un minimum de zéro.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

…

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2026-12-09 | ETU 1 |
| Recherche textuelle avec délai de déclenchement | [x] | 2026-12-09 | ETU 1 |
| Filtres (statut, date, catégorie) | [x] | 2026-12-09 | ETU 1 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-09 | ETU 1 |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-09 | ETU 1 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

- L'utilisateur choisit un filtre dans le formulaire GET ; sa valeur est envoyée dans l'URL, par exemple `categorie`, `statut` ou `du`/`au`.
- Le contrôleur lit `Flight::request()->query`, valide la valeur puis la transmet au modèle.
- Le modèle ajoute une condition `WHERE` paramétrée à la requête préparée ; les mêmes filtres servent au comptage utilisé pour la pagination.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion (`/login`) | Email obligatoire, format valide, 150 caractères maximum ; mot de passe obligatoire ; compte actif et non verrouillé | « Veuillez saisir un email valide. » ; « Le mot de passe est obligatoire. » ; « Identifiants invalides ou compte indisponible. » |
| Inscription (`/register`) | Nom obligatoire de 2 à 100 caractères ; prénom facultatif de 2 à 100 caractères ; email valide de 150 caractères maximum ; mot de passe d'au moins 8 caractères ; confirmation identique au mot de passe | « Le nom doit contenir au moins 2 caractères. » ; « Le nom ne peut pas dépasser 100 caractères. » ; « Veuillez saisir un email valide. » ; « Le mot de passe doit contenir au moins 8 caractères. » ; « La confirmation ne correspond pas au mot de passe. » |
| Mot de passe oublié (`/mot-de-passe-oublie`) | Email obligatoire, format valide, 150 caractères maximum | « Veuillez saisir un email valide. » |
| Réinitialisation (`/reset-password`) | Jeton valide et non expiré ; mot de passe d'au moins 8 caractères ; confirmation identique | « Ce lien de réinitialisation est invalide ou expiré. » ; « Le mot de passe doit contenir au moins 8 caractères. » ; « La confirmation ne correspond pas au mot de passe. » |
| Catégories (`/categories/nouvelle`, `/categories/@id/modifier`) | Nom obligatoire, 255 caractères maximum et unique ; description de 1000 caractères maximum ; état limité à 0 ou 1 lors d'une modification | « Le nom est obligatoire. » ; « Le nom ne peut pas dépasser 255 caractères. » ; « Cette catégorie existe déjà. » ; « La description ne peut pas dépasser 1000 caractères. » ; « Veuillez sélectionner un état valide. » |
| Produits (`/produits/nouveau`, `/produits/@id/modifier`) | Référence obligatoire, 100 caractères maximum et unique ; nom obligatoire, 150 caractères maximum ; description de 1000 caractères maximum ; prix, stock et seuil entiers positifs ou nuls ; catégorie existante ; état limité à 0 ou 1 ; motif de changement de prix de 255 caractères maximum | « La référence est obligatoire. » ; « Cette référence est déjà utilisée. » ; « Le nom du produit est obligatoire. » ; « Le prix doit être un entier positif ou nul. » ; « Veuillez sélectionner une catégorie valide. » ; « Veuillez sélectionner un état valide. » |
| Utilisateurs admin (`/admin/utilisateurs/nouveau`, `/admin/utilisateurs/@id/modifier`) | Nom de 2 à 100 caractères ; prénom de 2 à 100 caractères s'il est rempli ; email valide, 150 caractères maximum et unique ; téléphone de 30 caractères maximum ; adresse de 255 caractères maximum ; rôle existant ; état limité à 0 ou 1 ; mot de passe d'au moins 8 caractères avec confirmation ; impossible de désactiver son propre compte ou le dernier administrateur actif | « Le nom doit contenir au moins 2 caractères. » ; « Veuillez saisir une adresse email valide. » ; « Cette adresse email est déjà utilisée. » ; « Veuillez sélectionner un rôle valide. » ; « Le mot de passe doit contenir au moins 8 caractères. » ; « La confirmation ne correspond pas au mot de passe. » ; « Vous ne pouvez pas désactiver votre compte ni retirer votre propre rôle administrateur. » |
| Mouvements de stock (`/mouvements-stock/nouveau`) | Point de vente actif obligatoire ; type limité à `ENTREE`, `SORTIE` ou `AJUSTEMENT` ; motif de 500 caractères maximum ; au moins une ligne ; chaque produit doit exister, être actif et apparaître une seule fois ; quantité entière supérieure à zéro (ou positive ou nulle pour un ajustement) ; stock suffisant pour une sortie | « Sélectionnez un point de vente valide. » ; « Sélectionnez un type de mouvement valide. » ; « Choisissez un produit. » ; « Ce produit est déjà présent dans le mouvement. » ; « Saisissez une quantité entière. » ; « La quantité doit être supérieure à zéro. » ; « Stock insuffisant pour … » |

> Tous les formulaires POST sont protégés par un jeton CSRF vérifié côté serveur (`app/Support/Csrf.php`) et le bouton d'envoi est désactivé pendant la soumission (`app/views/partials/loading.php`), ce qui couvre la protection contre le double envoi.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

- **Entités concernées (soft delete)** : `categories`, `produits`, `utilisateurs` (colonnes `deleted_at` ajoutées via `ALTER TABLE` ; voir `schema.sql` + `migration_etape5_deleted_at.sql`). La « suppression normale » côté UI appelle `deleted_at = NOW()` et désactive l’enregistrement (`actif = 0`) pour catégories/produits/utilisateurs ; la suppression SQL physique reste disponible uniquement en suppression définitive et réservée aux **administrateurs** (catégories).
- **Listes/recherches** : filtres/listes métier excluent `deleted_at IS NULL` (`Categorie`, `Produit`, `Utilisateur`). Les formulaires de création n’affichent pas les éléments supprimés logiquement (sélections basées sur listes actives/filtrées).
- **Données liées (blocage par défaut)** :
  - **Catégories** : suppression logique autorisée uniquement si **aucun produit non supprimé** n’y est rattaché ; sinon message invitant à désactiver. Suppression définitive (admin) bloquée si produits liés non supprimés. Pas de cascade.
  - **Produits** : suppression logique, historique (commandes/lignes, mouvements/inventaires) conservé. Pas de cascade destructive.
  - **Utilisateurs** : suppression logique avec gardes (pas soi-même, pas dernier admin actif). Données historiques conservées (pas d’anonymisation forcée dans cette étape).
- **Historique** : journalisation via `historique_actions` pour désactivation/réactivation et suppressions logiques/définitives lorsque applicable.


## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-11 | deux |
| Chiffre d'affaires | [x] | 2026-12-11 | deux |
| Commandes en attente | [x] | 2026-12-11 | deux |
| Choix de la période | [x] | 2026-12-11 | deux |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-11 | deux |
| Totaux identiques à ceux des listes | [x] | … | … |

> **Partie back réalisée le 2026-12-09 —**
>
> - **Endpoint** : `GET /api/tableau-de-bord` (réponse JSON), accès réservé aux rôles **ADMINISTRATEUR** et **GESTIONNAIRE**.
> - **Modèle** (`App\Models\Commande`) : `dashboardSummary()` (commandes du jour, CA livré, commandes en attente, total net, panier moyen), `dashboardDailySeries()` (série d’évolution), `visibleTotals()` (totaux d’une liste filtrée, prêts pour l’affichage).
> - **Périodes acceptées** (`periode=…`) : `aujourdhui`, `7j`, `30j`, `mois`, `personnalise` (`du`/`au`, format `AAAA-MM-JJ`, 366 jours max). Les dates invalides renvoient une liste d’erreurs explicites et une période par défaut.
> - **Règles** : CA = commandes **livrées** (`delivered`) ; en attente = `draft` + `validated` ; total net = toutes les commandes de la période (mêmes règles que la liste) ; panier moyen = CA livré / nombre de livrées.


**Type de graphique choisi et justification :** **barres verticales** (histogramme), une barre par jour / semaine / mois selon la durée de la période (agrégation automatique côté back : ≤ 31 jours → jour, ≤ 120 jours → semaine, sinon mois). Les barres sont adaptées à une grandeur **additive** comme le chiffre d’affaires : elles comparent des montants discrets sur des périodes successives, sans suggérer une continuité artificielle. Le front devra fournir un tableau de données accessible en complément du graphique.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COUNT(*) AS orders_count,
       COALESCE(SUM(c.montant_net), 0) AS total_net,
       COALESCE(SUM(CASE WHEN c.statut = 'delivered' THEN 1 ELSE 0 END), 0) AS delivered_count,
       COALESCE(SUM(CASE WHEN c.statut = 'delivered' THEN c.montant_net ELSE 0 END), 0) AS delivered_net,
       COALESCE(SUM(CASE WHEN c.statut IN ('draft', 'validated') THEN 1 ELSE 0 END), 0) AS pending_count,
       COALESCE(SUM(CASE WHEN c.statut = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_count
FROM commandes c
INNER JOIN utilisateurs client ON client.id = c.client_id
WHERE date(c.date_commande) >= :date_from
  AND date(c.date_commande) <= :date_to;
-- Le WHERE inclut aussi la visibilité selon le rôle (voir Commande::listingConditions()).
```

Série utilisée pour le graphique (regroupement jour/semaine/mois fait ensuite en PHP) :

```sql
SELECT date(c.date_commande) AS jour,
       COUNT(*) AS orders_count,
       COALESCE(SUM(CASE WHEN c.statut = 'delivered' THEN c.montant_net ELSE 0 END), 0) AS revenue_net,
       COALESCE(SUM(CASE WHEN c.statut IN ('draft', 'validated') THEN 1 ELSE 0 END), 0) AS pending_count
FROM commandes c
INNER JOIN utilisateurs client ON client.id = c.client_id
WHERE date(c.date_commande) >= :date_from
  AND date(c.date_commande) <= :date_to
GROUP BY date(c.date_commande)
ORDER BY jour ASC;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Envoi d’un POST vers `/profil` avec des champs supplémentaires (ex. `role=ADMINISTRATEUR`, `role_id=1`) : le contrôleur ignore tout champ hors whitelist ; en base, `utilisateurs.role_id` reste inchangé (vérifié en pratique côté code et par revue : seule la mise à jour de `nom`/`email`/`date_modification` est effectuée, et la vue profil n’expose pas de champ rôle modifiable).

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire (2025-12-07)
- [x] Retour arrière et rafraîchissement sans perte de contexte (2025-12-07)
- [x] Message de succès et d’erreur après chaque action (2025-12-07) 
- [x] Indicateur de chargement ou retour visuel après une action (2025-12-07)
- [x] État « liste vide » avec consigne (2025-12-07) 
- [x] Aucune trace technique affichée à l’utilisateur (2025-12-07)
- [x] Messages accompagnés d’un texte ou d’une icône, pas seulement de la couleur (2025-12-07)
**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** listes et formulaires produits, catégories, clients, utilisateurs, commandes, mouvements de stock (conservation des filtres/tri/page dans l’URL, réaffichage des erreurs et saisies après soumission invalide).

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur minimale mesurée : 5,02:1 ; WCAG AA ≥ 4,5:1)
- [x] Affichage correct sur téléphone (testé à 320 et 375 px)
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Charte visuelle :**

- **Logo :** nom « PaperShop » accompagné du monogramme « P ».
- **Couleur principale :** violet `#7C57A7`, utilisé pour l'identité de marque.
- **Couleur d'accent :** lavande `#D8CBE8`, avec une touche rose poudré `#F7E0E3`.
- **Ton des messages :** clair, bref et explicite ; indiquer l'action réussie ou le problème et la prochaine étape utile.

**Règles des composants :** boutons principaux violets, secondaires lavande, actions destructives rouges ; champs avec dimensions, bordures et focus cohérents ; tableaux avec en-têtes lavande, cellules alignées et séparateurs uniformes.

**Remarques de la personne qui a testé et corrections apportées :**
il a dit ok
…

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 | Copilot | Vérification de la création d'une commande avec plusieurs lignes | Test SQLite en mémoire : création d'une commande avec deux lignes | Aucune : la fonction était déjà implémentée |
| 2 | Copilot | Vérification du prix unitaire enregistré dans chaque ligne | Test SQLite en mémoire : le prix de la ligne reste inchangé après modification du prix produit | Aucune : la fonction était déjà implémentée |
| 2 | Copilot | Vérification du recalcul du total après modification des lignes | Test SQLite en mémoire : remplacement d'une ligne, `montant_total` et `montant_net` vérifiés à 3600 | Aucune : la fonction était déjà implémentée |
| 2 | Copilot | Vérification des statuts et transitions d'une commande | Test SQLite en mémoire : `draft` vers `validated` puis `delivered`, `draft` vers `cancelled`, transition invalide refusée | Aucune : la fonction était déjà implémentée |
| 2 | Copilot | Vérification de la liste et du détail d'une commande | Test SQLite en mémoire : client et deux lignes présents dans les données de liste et de détail ; vues contrôlées | Aucune : la fonction était déjà implémentée |
| 2 | Copilot | Vérification des droits de modification d'une commande | Test SQLite en mémoire : propriétaire autorisé ; autre utilisateur refusé, lignes inchangées | Aucune : la fonction était déjà implémentée |
| 2 | Copilot | Vérification de l'annulation d'une commande par un gestionnaire | Test SQLite en mémoire : utilisateur refusé, gestionnaire autorisé à annuler une commande validée ; bouton de confirmation présent | Aucune : la fonction était déjà implémentée |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-06 | ≈ 2 h | Création du dépôt GitHub partagé, structure initiale du projet, `.gitignore`, conventions de travail | Installer et configurer l’environnement PHP/Composer | Aucun |
| 2026-12-07 | ≈ 6 h | Installation de FlightPHP, schéma SQLite + `seed.sql`, authentification et rôles (inscription, connexion, reset mot de passe, vérification e-mail, anti-bruteforce), CRUD produits/catégories/utilisateurs, vues clients, navigation et fil d’Ariane | Finaliser les formulaires et le parcours commande | Configuration FlightPHP/autoload, ajustements de routes et de droits par rôle |
| 2026-12-08 | ≈ 7 h | Commandes et lignes (backend + pages), mouvements de stock, formulaires complets (CSRF, validations, erreurs par champ), suppression logique (`deleted_at`) avec règles sur les données liées, profil utilisateur | Tableau de bord, design final, scénario de démonstration | Choix des règles de suppression (catégories/produits, historique), erreurs `git index.lock` dues à des processus concurrents |
| 2026-12-09 | ≈ 3 h | Backend du tableau de bord (API JSON : commandes du jour, CA livré, commandes en attente, périodes et séries), `visibleTotals`, documentation de l’étape 6 | Front du tableau de bord (cartes + graphique), design final | Branche divergente avec `origin/main` (stratégie de pull à définir) |
| 2026-12-11 | ≈ 5 h | Front du tableau de bord (cartes, sélecteur de période, graphique), charte visuelle et composants, contraste vérifié (5,02:1), scénario de démonstration complet | Mettre à jour le tableau d’ensemble, vérifier README/`schema.sql`/`seed.sql`, commit final | Accessibilité/contraste, cohérence des totaux entre tableau de bord et listes |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1, `mitiela14`) | Initialisation du dépôt et configuration de FlightPHP ; authentification et sécurité (inscription/connexion, rôles, reset de mot de passe, vérification e-mail, anti-bruteforce) ; vues clients ; navigation et fil d’Ariane ; formulaires complets (CSRF, validations serveur, erreurs par champ) ; suppression logique et migrations `ALTER TABLE` ; profil utilisateur (nom/e-mail, mot de passe, rôle verrouillé) ; backend du tableau de bord (API JSON, agrégations, périodes) ; documentation d’avancement et README. |
| Membre 2 (ETU 2, `nyandomm6-crypto`) | Structure SQL (schéma, seed) et modèles ; CRUD utilisateurs (admin), produits et catégories ; recherche, filtres, tri et pagination côté serveur ; fiches détail client et produit ; mouvements de stock ; pages commandes et lignes de commande ; front du tableau de bord (cartes, sélecteur de période, graphique) ; charte visuelle et composants cohérents ; vérification du contraste ; scénario de démonstration final. |

---

## Bilan du binôme

**Points réussis :** Application PaperShop fonctionnelle de bout en bout : authentification et rôles, gestion des produits/catégories, clients, commandes et lignes, mouvements de stock, profil et tableau de bord. Les données passent par PDO/SQLite avec requêtes préparées, contraintes et transactions pour les commandes. La suppression logique (`deleted_at`) masque les enregistrements des listes/recherches tout en conservant l’historique, avec une suppression définitive réservée à l’administrateur et bloquée si des données liées existent. Le tableau de bord applique les mêmes règles de visibilité et de filtres que les listes, avec validation serveur des périodes. Enfin, la charte visuelle, le responsive et le contraste (WCAG AA) ont été vérifiés, et le scénario de démonstration se déroule sans erreur.

**Difficultés principales du projet :** La configuration initiale de FlightPHP (routes, autoload, vues) ; la conception des règles de suppression logique et des données liées (catégories/produits, historique des commandes) ; la synchronisation Git entre branches (divergences, conflits, verrous `index.lock`) ; la cohérence des totaux entre tableau de bord et listes ; l’accessibilité et le contraste des couleurs.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une requête suit un chemin clair : URL → route FlightPHP → contrôleur → modèle/PDO → vue HTML. Les données d’un formulaire arrivent en POST et doivent être validées côté serveur (jeton CSRF, types, bornes, droits) avant toute écriture. L’accès à la base se fait avec PDO et des requêtes préparées ; les opérations multi-tables (commande + lignes + totaux) sont encapsulées dans des transactions. Les filtres, le tri et la pagination sont construits côté serveur et conservés dans l’URL pour retrouver le même contexte après un retour ou un rafraîchissement. Enfin, la visibilité des données dépend du rôle (administrateur, gestionnaire, utilisateur, client) et est vérifiée à chaque action.

**Points à reprendre avec l’enseignant :** Bonnes pratiques de migration d’une base existante (`ALTER TABLE` vs `schema.sql`) ; stratégie de branches et de pull requests à privilégier (`dev`/`main`) ; mise en place de tests automatisés et de jeux de données de démonstration ; validation avancée de l’accessibilité (contrastes, navigation clavier, lecteurs d’écran).
