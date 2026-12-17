# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** expiration de la vérification e-mail calculée avec `date()` (heure locale) au lieu de `gmdate()` (UTC), ce qui allonge le jeton d'environ 3 heures ; envoi d'e-mails simulé via les logs (pas de SMTP réel) ; tests réalisés manuellement, sans tests automatisés (PHPUnit) ; limitation par IP basée sur `REMOTE_ADDR`, à revoir derrière un proxy.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 2026-05-15 |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | Terminé | 2026-05-15 |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 2026-05-15 | ETU 1 |
| Restauration d'un élément | [x] | 2026-05-15 | ETU 1 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-05-15 | ETU 1 |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-05-15 | ETU 1 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-05-15 | ETU 1 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

- **Produit / catégorie :** un produit ne peut être restauré que si sa catégorie existe encore et n’est pas elle-même dans la corbeille. Sinon, la restauration est refusée avec un message demandant de restaurer d’abord la catégorie. À l’inverse, la suppression logique d’une catégorie ne supprime pas automatiquement ses produits ; les produits déjà liés restent en base (et restent visibles/masqués selon leur propre état). Cela évite de restaurer un produit « orphelin » côté métier.
- **Catégorie / produits :** la suppression définitive d’une catégorie est refusée si elle est encore référencée par des produits (y compris des produits présents dans la corbeille), car la contrainte de clé étrangère `produits.categorie_id -> categories.id` l’interdirait. Il faut d’abord supprimer définitivement ou réaffecter ces produits.
- **Utilisateur / commandes :** la suppression logique d’un utilisateur ne modifie pas ses commandes (elles restent liées par `utilisateur_id`) ; la restauration redonne simplement accès au compte. La suppression définitive d’un utilisateur est refusée s’il est encore référencé par des données liées (ex. commandes) grâce aux contraintes FK, et le contrôleur bloque aussi les cas dangereux (propre compte, dernier administrateur actif).
- **Journalisation :** chaque restauration (`restaurer`) et suppression définitive (`supprimer_definitif`) est enregistrée dans `historique_actions` avec l’utilisateur connecté, la table concernée, l’identifiant et des détails non sensibles (nom/référence, hash d’e-mail pour les utilisateurs).

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non, pas de vidage automatique pour l’instant. La corbeille sert de filet de sécurité : une suppression peut être détectée tardivement (erreur, contrôle, besoin d’audit). Un délai automatique risque de supprimer définitivement des données encore utiles sans validation humaine. Si un nettoyage automatique est ajouté plus tard, il faudra un délai explicite (ex. 30/90 jours), une information claire dans l’interface, un journal des purges, et des exceptions pour les éléments encore référencés ou soumis à une obligation de conservation.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-15 | ETU 2 |
| Alerte de commandes en retard | [x] | 2026-12-15 | ETU 2 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-15 | ETU 2 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-15 | ETU 2 |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-15 | ETU 2 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : propre à chaque produit, via `produits.seuil_alerte` (valeur saisie lors de la création/modification, minimum 0). Un produit est en alerte quand `quantite_stock <= seuil_alerte`.
- Critère d'une commande en retard : une commande est en retard si son statut est `draft` (brouillon) ou `validated` (validée) et si sa date de création est antérieure ou égale à 7 jours. Les commandes livrées ou annulées sont exclues.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM produits
WHERE deleted_at IS NULL
  AND quantite_stock <= seuil_alerte;
```

**Requête SQL de l'alerte de commandes en retard :**

```sql
SELECT COUNT(*)
FROM commandes
WHERE statut IN ('draft', 'validated')
  AND date(date_commande) <= date('now', '-7 days');
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 2026-12-15 | ETU 2 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 2026-12-15 | ETU 2 |
| Activation et désactivation des notifications | [x] | 2026-12-15 | ETU 2 |
| Préférences enregistrées côté serveur | [x] | 2026-12-15 | ETU 2 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-15 | ETU 2 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Tableaux associatifs de libellés français/anglais dans les vues PHP partagées (`app/views/partials/nav.php` et `app/views/dashboard/daily-orders.php`). Cette solution légère convient au périmètre actuel sans ajouter de dépendance de traduction ; le français reste la langue par défaut.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-05-15 | ETU 1 |
| Saisie du formulaire conservée après l'échec | [x] | 2026-05-15 | ETU 1 |
| Bouton pour réessayer | [x] | 2026-05-15 | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-05-15 | ETU 1 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-05-15 | ETU 1 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Test manuel sur le formulaire « Nouvelle commande » (`/commandes/nouvelle`) avec les outils navigateur (onglet Réseau > Hors ligne / Online), puis vérification en coupant le serveur local. Résultat : le statut en ligne/hors ligne s’affiche, la saisie reste dans le formulaire après échec réseau, un message clair s’affiche avec le bouton « Réessayer l’envoi » ; après reconnexion, le renvoi utilise la même requête et redirige vers la commande créée sans créer de doublon.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Quand la connexion coupe après l’envoi, le navigateur peut ne pas recevoir la réponse alors que le serveur a déjà créé la commande. L’utilisateur pense que l’action a échoué et renvoie le même formulaire, ce qui crée une seconde commande. Pour l’éviter, le formulaire de création envoie une clé d’idempotence unique (`idempotency_key`) conservée côté client : le serveur réutilise la commande déjà créée pour cette même clé/créateur au lieu d’en insérer une nouvelle.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :**

- Les liens de vérification d’adresse, de changement d’adresse et de réinitialisation du mot de passe sont simulés dans les logs ou la page de démonstration : aucun serveur SMTP réel n’est configuré.
- Le réglage des notifications est enregistré côté serveur, mais aucun système d’envoi, de file ou de notification globale n’est encore implémenté.
- Les traductions sont limitées aux libellés principaux du menu et du tableau de bord via des tableaux PHP : le reste de l’application reste principalement en français.
- La persistance utilise SQLite et une base locale suivie dans le dépôt ; elle convient à une démonstration scolaire, pas à une forte charge concurrentielle ni à un déploiement multi-instance.
- Les comptes et mots de passe du fichier de données sont uniquement des comptes de démonstration locale.
- Il n’existe pas encore de suite PHPUnit complète ni de tests automatisés commités pour tous les parcours critiques ; une grande partie des vérifications reste manuelle ou basée sur des scripts isolés.

---

**Sources de recherche utilisées :**

- PHP : https://www.php.net/manual/fr/
- FlightPHP : https://flightphp.com/
- PDO SQLite : https://www.php.net/manual/fr/ref.pdo-sqlite.php
- SQLite : https://www.sqlite.org/lang.html
- OWASP Cross-Site Request Forgery Prevention: https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- OWASP Password Storage: https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html
- W3C HTML accessibility: https://www.w3.org/WAI/
- Dépôt du projet : https://github.com/mitiela14/PaperShop

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** https://github.com/mitiela14/PaperShop/commit/24a454ce043e60d7220b2c76fb3a3000c3ece01d

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Divers (selon étapes) | GitHub Copilot | Aide au **débogage**, à la **correction d’erreurs** et à des explications sur des **notions difficiles** (avec lecture de la documentation et des sources) | Relecture du code, tests manuels des parcours, vérification des comportements attendus et cohérence avec le projet | Reformulation/adaptation au contexte (noms, structure, règles métier), corrections manuelles, rejet des suggestions inadaptées |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Exemple : Copilot a proposé une correction qui masquait un problème de logique (ou une requête/condition inadaptée au schéma). On l’a repéré en testant le cas réel, en relisant le code et la documentation (PHP/SQLite/Flight), puis on n’a gardé que l’idée utile après adaptation ou on a rejeté la suggestion.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Grâce à Copilot comme point de départ (explications et pistes), on a mieux compris des points comme le stockage/validation de jetons, les contraintes et jointures SQLite, et la gestion d’un état réseau avec idempotence côté formulaire. On a ensuite vérifié dans la documentation officielle et dans le code du projet avant d’appliquer.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-05-15 | 3 h | ETU 1 : corbeille, restauration, suppression définitive, règles sur les données liées, journalisation des restaurations/suppressions et gestion hors ligne avec reprise sans doublon. | Vérifier régulièrement les protections des nouvelles routes et la lisibilité des parcours sur mobile. | Aucun blocage majeur ; il a fallu vérifier les contraintes des données liées avant la purge définitive. |
| 2026-12-15 | 4 h | ETU 2 : alertes de stock bas et commandes en retard, liens filtrés, texte/icône, préférences de langue et notifications, persistance SQLite, puis documentation du suivi. | Préparer la démonstration finale complète et faire relire le dernier scénario sur les deux appareils. | Aucun blocage technique majeur ; l’envoi réel d’e-mail reste hors périmètre sans SMTP. |
| 2026-12-15 | 2 h | Les deux membres : contrôle des droits, vérification des secrets, reconstruction SQLite depuis les scripts, mise à jour du README, des faiblesses connues et du jalon final. | Relire le scénario de démonstration et finaliser le bilan oral. | Aucun blocage bloquant ; les tests automatisés PHPUnit restent limités. |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | mitiela14 — corbeille complète (affichage, restauration, purge réservée à l’administrateur), règles sur les données liées, journalisation des restaurations/suppressions, gestion hors ligne du formulaire de commande, tentative de reprise et prévention des doublons, ainsi que vérifications de qualité Git et README. |
| Membre 2 (ETU 2) | nyandomm6-crypto — alertes du tableau de bord (stock bas et commandes en retard), seuils propres aux produits, requêtes SQL, liens filtrés, présentation avec texte/icône, préférences utilisateur (langue et notifications), persistance côté serveur et documentation des fonctions réalisées. |

---

## Bilan final du projet

**Points réussis :** La corbeille et la restauration sont en place avec des règles claires sur les données liées et une journalisation des actions importantes. Les alertes (stock bas, commandes en retard) sont calculées côté base avec des liens vers des listes filtrées, et les préférences (langue/notifications) sont persistées côté serveur. La gestion de perte de connexion sur le formulaire de commande limite les doublons grâce à une clé d’idempotence, et le contrôle qualité final (droits, secrets, rebuild SQLite, parcours mobile/desktop) a été fait.

**Difficultés principales du projet :** Cohérence des règles métier (suppression/restauration selon FK et état des liens), gestion des fuseaux/temps pour certains jetons selon l’environnement, envois d’e-mails encore simulés (pas de SMTP), et limites de la base SQLite en contexte multi-utilisateurs/charge.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route relie une URL et un verbe HTTP à un traitement ; les données arrivent via query string, corps de requête ou paramètres d’URL et doivent être validées côté serveur. L’accès à la base passe par des requêtes préparées (PDO) pour la sécurité et la fiabilité, et la logique métier (droits, statuts, totaux, alertes) doit rester côté serveur, pas seulement dans l’interface.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Au début, l’IA servait surtout à débloquer sur des erreurs ponctuelles ; ensuite on l’a utilisée plus comme aide à la compréhension (concepts, doc) tout en vérifiant systématiquement dans le code et en testant. On garde l’habitude de ne pas copier aveuglément : adapter au projet, tester, et rejeter ce qui casse les règles métier ou la sécurité.

**Points à reprendre avec l'enseignant :** Mise en place d’un envoi d’e-mails réel (SMTP) et bonne gestion des liens temporaires ; éventuels tests automatisés (PHPUnit) sur les parcours critiques ; gestion d’IP/limitations derrière proxy ; et stratégie de nettoyage automatique de la corbeille si souhaitée plus tard.
