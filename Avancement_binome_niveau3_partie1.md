# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Aucun point bloquant identifié lors de la vérification du 2026-12-11 (contrôle du code et parcours de démonstration).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-11 |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | Terminé | 2026-12-11 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 2026-12-11 |
| 6 | Jalon de la partie 1 | Terminé | 2026-12-11 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-11 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-11 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-11 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-11 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-11 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 2026-12-11 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-11 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 10 minutes. C'est suffisant pour ouvrir l'e-mail et choisir un nouveau mot de passe, tout en réduisant fortement la durée pendant laquelle un lien intercepté reste exploitable.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 en base. Le lien contient le jeton en clair, mais la base ne conserve que son empreinte : une lecture de la base ne permet donc pas de reconstituer un lien valide.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé. Le lien est écrit dans le journal du serveur (`error_log`) et affiché dans une zone « démo locale » sur la page ; aucun serveur SMTP n'est configuré.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un jeton qui n'expire pas reste valide indéfiniment si l'e-mail est conservé ou intercepté. Un jeton à usage unique empêche de rejouer le même lien après une première réinitialisation. Les deux règles réduisent la fenêtre d'attaque et le risque de prise de contrôle du compte.

**Limitation des demandes :** 3 demandes maximum par adresse e-mail et 10 par adresse IP sur une fenêtre de 15 minutes ; au-delà, aucune nouvelle demande n'est traitée mais le message affiché reste identique pour ne pas révéler l'existence du compte.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (`email_verifie_le`) | [x] | 2026-12-11 | ETU 2 |
| Lien de vérification envoyé à l'inscription (simulation via les logs) | [x] | 2026-12-11 | ETU 2 |
| Renvoi possible du lien (simulation via les logs) | [x] | 2026-12-11 | ETU 2 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-11 | ETU 2 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-11 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-11 | ETU 2 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :** La connexion et la consultation restent permises, mais toute création, modification ou suppression est refusée tant que `email_verifie_le` est vide. Les comptes existants non vérifiés restent en lecture seule ; ils ne sont pas marqués comme vérifiés automatiquement. La déconnexion et le parcours de vérification restent accessibles.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma (`historique_actions`) | [x] | 2026-12-11 | ETU 2 |
| Connexions échouées enregistrées | [x] | 2026-12-11 | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-11 | ETU 2 |
| Changements de rôle enregistrés | [x] | 2026-12-11 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | ETU 2 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-11 | ETU 2 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-11 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexions échouées (tentative de login invalide, compte verrouillé/inactif selon le cas journalisé) | Détecter des tentatives d’intrusion, comprendre les échecs d’accès et garder une trace exploitable sans écrire de mot de passe ni de jeton. |
| Suppressions logiques (catégorie, produit, utilisateur, etc.) | Retracer qui a désactivé/masqué une donnée métier, quand et sur quel enregistrement, pour l’audit et la traçabilité. |
| Suppressions définitives (depuis la corbeille ou actions réservées aux administrateurs) | Tracer les suppressions irréversibles, limiter les risques et pouvoir enquêter en cas d’erreur ou d’abus. |
| Changements de rôle (utilisateur) | Suivre les évolutions de privilèges (risque sécurité), avec l’ancien/nouveau rôle quand disponible. |
| Restaurations et suppressions définitives en corbeille (éléments concernés) | Garder une trace des retours depuis la corbeille et des purges définitives effectuées par un administrateur. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-11 | ETU 1 |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-11 | ETU 1 |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-11 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-11 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `draft` (brouillon) | `validated` | Administrateur, gestionnaire ou utilisateur propriétaire de la commande |
| `draft` (brouillon) | `cancelled` | Administrateur ou gestionnaire |
| `validated` (validée) | `delivered` | Administrateur ou gestionnaire |
| `validated` (validée) | `cancelled` | Administrateur ou gestionnaire |
| `delivered` (livrée) | aucun | — |
| `cancelled` (annulée) | aucun | — |

**Constat :** le contrôle des transitions existait déjà côté serveur dans `Commande::changeStatus()` (rôles et statut de départ vérifiés, mise à jour conditionnelle). Cette étape ajoute la table `historique_statuts_commandes`, l'enregistrement automatique dans la même transaction et l'affichage chronologique dans le détail de la commande.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé : la page affiche « Le lien est invalide ou expiré » et la soumission renvoie « Ce lien de réinitialisation est invalide ou expiré. » (HTTP 200) |
| Jeton de réinitialisation déjà utilisé | Refusé | Premier usage accepté (HTTP 303), rejeu refusé avec le message « invalide ou expiré » (HTTP 200) |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Message générique identique pour adresse connue et inconnue ; aucun jeton n'est créé pour l'adresse inconnue |
| Plusieurs demandes rapprochées | Limite appliquée | 5 demandes envoyées pour la même adresse → 3 enregistrées ; les suivantes sont ignorées avec le même message générique |
| Accès au journal avec un compte non administrateur | Refus (403) | Gestionnaire et utilisateur → HTTP 403 ; administrateur → HTTP 200 |
| Changement de statut non autorisé par un utilisateur | Refus | Utilisateur : livraison et annulation refusées (`DomainException`) ; transition livrée → annulée refusée (`UnexpectedValueException`) ; aucune ligne d'historique ajoutée |

**Autres tests réalisés :**

- Rechargement complet de `schema.sql` puis `seed.sql` dans une base neuve : OK.
- `php -l` sur tous les fichiers PHP modifiés : aucune erreur de syntaxe.
- Durée de vie du jeton mesurée à 600 secondes (10 minutes) dans la base.
- Formulaire sans jeton CSRF valide : soumission refusée par redirection avec message d'erreur.
- Les messages d'erreur ne distinguent pas une adresse connue, inconnue ou inactive.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** https://github.com/mitiela14/PaperShop/commits/etape5-6-tests-jalon

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Prérequis / étapes diverses | GitHub Copilot | Aide au **débogage**, à la **correction d’erreurs** et à des explications sur des **notions difficiles** (avec lecture de la documentation et des sources) | Relecture du code, tests manuels des parcours, vérification des comportements attendus et cohérence avec le projet | Reformulation/adaptation au contexte (noms, structure, règles métier), corrections manuelles, rejet des suggestions inadaptées |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Exemple : Copilot a proposé une correction qui masquait un problème de logique (ou une requête/condition inadaptée au schéma). On l’a repéré en testant le cas réel, en relisant le code et la documentation (PHP/SQLite/Flight), puis on n’a gardé que l’idée utile après adaptation ou on a rejeté la suggestion.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | ≈ 2 h | Vérification des prérequis du niveau 2 ; contrôle de l'étape « mot de passe oublié » déjà en place ; ajout de la limitation des demandes (3 par e-mail et 10 par IP sur 15 minutes) ; tests du parcours complet et du rejeu de jeton | Attente de validation avant de passer à l'étape 2 (vérification de l'adresse e-mail) | Aucun |
| 2026-12-11 | ≈ 30 min | Étape 4 : constat des transitions déjà contrôlées côté serveur ; ajout de la table `historique_statuts_commandes`, de l'enregistrement automatique et de l'affichage chronologique dans le détail d'une commande ; tests des transitions autorisées et refusées | Attente de validation avant l'étape 5 (tests de sécurité) | Aucun |
| 2026-12-11 | ≈ 1 h 30 | Étape 5 : tests des jetons (expiré, déjà utilisé), de l'énumération des adresses, de la limitation des demandes, de l'accès au journal (403) et des changements de statut non autorisés ; étape 6 : alignement de `schema.sql`, mise à jour du `README`, validation du jalon | Attente de validation avant la partie 2 | Aucun |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | RAPANOELA Ny Antema Zo Mitia — vérification des prérequis du niveau 2 ; étape 1 (mot de passe oublié : pages de demande et de saisie, jeton aléatoire haché, expiration 10 minutes, usage unique, message générique, limitation des demandes) ; étape 4 (table d'historique des statuts, enregistrement transactionnel, affichage chronologique, transitions autorisées) ; étape 5 (tests de sécurité) ; étape 6 (jalon, `README`, alignement de `schema.sql`) |
| Membre 2 (ETU 2) | Raherinjato Ny Ando Linah — étape 2 (vérification de l'adresse e-mail, renvoi du lien, accès limité tant que l'adresse n'est pas vérifiée, changement d'adresse sécurisé) ; étape 3 (journal des actions sensibles : table `historique_actions`, connexions échouées, suppressions, changements de rôle, écran `/admin/journal`, filtres et pagination, aucune donnée sensible) ; charte et présentation des pages |

---

## Bilan de la partie 1

**Points réussis :** le parcours complet de réinitialisation fonctionne (demande → lien → nouveau mot de passe → connexion) avec un jeton aléatoire stocké haché, une expiration de 10 minutes et un usage unique. La limitation des demandes et le message générique évitent l'énumération des comptes. Le journal des actions sensibles est réservé à l'administrateur, filtrable et paginé, et l'historique des changements de statut s'affiche de façon chronologique. Les six tests de sécurité demandés passent et le dépôt reste propre.

**Difficultés principales :** le décalage de fuseau horaire entre le stockage du jeton et `datetime('now')` de SQLite (le jeton restait valable environ 3 heures de trop, corrigé en stockant l'expiration en UTC) ; les conflits Git entre branches travaillées en parallèle, résolus à la main ; l'ajout de la limitation des demandes sans révéler si le compte existe ; la compréhension des rôles autorisés pour chaque transition de statut.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un jeton de réinitialisation doit être aléatoire, stocké haché en base (jamais en clair), expirer vite et ne servir qu'une seule fois. Il faut aussi répondre le même message que le compte existe ou non, limiter le nombre de demandes, contrôler les rôles et les transitions côté serveur (jamais uniquement dans l'interface), et journaliser les actions sensibles sans jamais y écrire de mot de passe ni de jeton.

**Points à reprendre avec l'enseignant :** brancher un envoi réel d'e-mails (SMTP) à la place de la simulation par les logs ; ajouter des tests automatisés (PHPUnit) pour les jetons et les autorisations ; vérifier la limitation des demandes derrière un proxy (récupération de la vraie IP) ; approfondir la révocation de session après un changement de mot de passe.
