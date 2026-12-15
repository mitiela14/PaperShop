# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004226(mitiela14) /ETU004147(nyandomm6-crypto)
**Classe / promotion** : L3 - S5 / P18
**Branche de travail** : `etape-1-webservice`
**Tag de l'état initial** : `v0`
**Dépôt Git** : https://github.com/mitiela14/PaperShop

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 30 | a1ff358 |
| 1 | Isoler le modèle | Fait | 5 | — (non commité) |
| 2 | Première route API v1 | Fait | 20 | — (non commité) |
| 3 | Codes HTTP et erreurs JSON | À faire | | |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 0 — Préparation

```
$ git checkout -b etape-1-webservice
$ git tag v0
$ curl -i http://localhost:8000/commandes
HTTP/1.1 303 See Other
Location: /login

$ curl -i http://localhost:8000/login
HTTP/1.1 200 OK
<title>PaperShop - Connexion</title>
```

La page `/commandes` exige une connexion : la redirection 303 vers `/login` est le comportement attendu. La page de connexion s'affiche bien (200). Le serveur local a été lancé avec `php -S localhost:8000 -t public`.

### Partie 1 — Isoler le modèle

```
$ grep -nEi '(select|insert|update|delete|from|where)' app/config/routes.php
# Uniquement des noms de routes/méthodes (ex. ->post('/categories/@id/modifier', ...)), aucune requête SQL.

$ grep -RniE '\->(query|prepare|exec)\s*\(|SELECT\s|INSERT\s' app/views
# Aucune requête SQL (les occurrences de "select" sont des balises HTML <select>).
```

Le SQL de la ressource `commandes` est déjà isolé dans `app/Models/Commande.php` (requêtes préparées, transactions) et appelé par les contrôleurs web. Aucun modèle créé ni modifié, conformément à la consigne reçue.

### Partie 2 — `GET /api/v1/commandes`

```
$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json

[]

$ curl -i http://localhost:8000/api/v1/commandes/999
HTTP/1.1 404 Not Found
Content-Type: application/json

{"error":"Commande introuvable."}
```

La table `commandes` est vide sur la branche `v0` : la liste renvoie `[]`, ce qui est un JSON valide. Le format v1 expose les colonnes brutes : `id`, `numero_commande`, `client_id`, `point_vente_id`, `date_commande`, `montant_total`, `montant_reduction`, `montant_net`, `statut`.

### Partie 3 — 404 JSON

```
(commande + réponse)
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` (un tableau JSON vide), avec le code `200` et `Content-Type: application/json`. Oui, c'est du JSON parfaitement valide : un client peut faire `JSON.parse()` et obtenir un tableau vide, sans cas spécial.

**Comparaison page `/commandes` vs réponse JSON :** la page HTML exige une connexion (303 vers `/login`) et enrichit les données (noms, filtres, actions) ; la v1 est publique et renvoie uniquement les colonnes brutes de la table, sans HTML ni mise en forme.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | Classe `CommandeControllerV1` introuvable, route en `500` | Casse des dossiers PSR-4 corrigée : `app/Api/V1/` au lieu de `app/api/v1/` |
| 2 | Erreur de syntaxe `use ()` dans la closure de groupe | Closure simplifiée en `static function (): void` |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 0 | OpenCode / Big Pickle | Récupérer la branche du binôme, poser `v0` et vérifier le démarrage | Adaptée : j'ai utilisé la branche existante au lieu d'en créer une seconde | `git tag`, `curl -i /commandes` (303), `curl -i /login` (200) |
| 1 | OpenCode / Big Pickle | Repérer le SQL direct et décider s'il faut créer `CommandeModel` | Rejetée la création d'un modèle dupliqué : le modèle existe déjà | `grep` sur routes/contrôleurs/vues, lecture de `app/Models/Commande.php` |
| 2 | OpenCode / Big Pickle | Créer routes/contrôleur/présenteur v1 à partir de l'énoncé | Adaptée : dossiers renommés en `app/Api/V1` (casse PSR-4) et `use ()` supprimé | `php -l`, `curl -i /api/v1/commandes` (200 JSON), `curl -i /api/v1/commandes/999` (404 JSON) |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

J'avais d'abord créé `app/api/v1/` en minuscules avec le namespace `App\Api\V1`. Composer PSR-4 est sensible à la casse : la classe n'était pas trouvée et la route renvoyait `500`. J'ai renommé les dossiers en `app/Api/V1` après avoir lu la trace dans le log du serveur. J'ai aussi corrigé un `function () use ()` invalide détecté par `php -l`.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


