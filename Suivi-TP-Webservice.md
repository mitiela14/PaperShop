# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004226(mitiela14) /ETU004147(nyandomm6-crypto)
**Classe / promotion** : L3 - S5 / P18
**Branche de travail** : `etape-10-facultatif` (remplace `etape-1-webservice`)
**Tag de l'état initial** : `v0`
**Tag de fin de TP (webservices)** : `v1.0-api` (posé sur `etape-10-facultatif`)
**Dépôt Git** : https://github.com/mitiela14/PaperShop

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 30 | a1ff358 |
| 1 | Isoler le modèle | Fait | 5 | 7abd0ef |
| 2 | Première route API v1 | Fait | 20 | 7abd0ef |
| 3 | Codes HTTP et erreurs JSON | Fait | 15 | 47099bc |
| 4 | POST, PUT, DELETE | Fait | 20 | — (non commité) |
| 5 | Validation et format d'erreur v1 | Fait | 20 | — (non commité) |
| 6 | Pourquoi versionner (exercice) | Fait | 20 | 60219ab |
| 7 | Version 2 | Fait | 40 | 77f77d5 |
| 8 | Dépréciation de la v1 | Fait | 10 | e2c92ba |
| 9 | Documentation | Fait | 15 | de5fa37 |
| 10 | Facultatif | Fait (1),(2) | 10 | — (non commité) |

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

{"erreur":"Commande introuvable."}
```

La table `commandes` est vide sur la branche `v0` : la liste renvoie `[]`, ce qui est un JSON valide. Le format v1 expose les colonnes brutes : `id`, `numero_commande`, `client_id`, `point_vente_id`, `date_commande`, `montant_total`, `montant_reduction`, `montant_net`, `statut`.

### Partie 3 — 404 JSON

```
$ curl -i http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable."}

$ curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable"}

$ curl -i -X POST http://localhost:8000/api/v1/commandes
HTTP/1.1 405 Method Not Allowed
Allow: GET, HEAD, OPTIONS
Content-Type: application/json

{"erreur":"Méthode non autorisée. Méthodes autorisées : GET, HEAD, OPTIONS"}

$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json

[]

$ curl -i http://localhost:8000/page-inexistante
HTTP/1.1 404 Not Found
<title>Page introuvable - PaperShop</title>
```

La classe `App\Api\Reponse` centralise `ok()` et `erreur()`. Le 404 d'une ressource absente et le 404 d'une route inconnue sous `/api` renvoient du JSON, tandis qu'une URL inconnue hors `/api` garde la page HTML `errors/404.php`. Le 405 a été ajouté en plus de l'énoncé : il renvoie également du JSON sous `/api` avec l'en-tête `Allow`.

### Partie 4 — POST / PUT / DELETE

```
$ curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":4,"point_vente_id":2,"montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
HTTP/1.1 201 Created
Location: /api/v1/commandes/6
Content-Type: application/json

{"id":6,"numero_commande":"CMD-20261215165551-4DE079DE72","client_id":4,"point_vente_id":2,"date_commande":"2026-12-15","montant_total":"15000","montant_reduction":"0","montant_net":"15000","statut":"draft"}

$ curl -i -X PUT http://localhost:8000/api/v1/commandes/6 \
  -H "Content-Type: application/json" \
  -d '{"client":"4","point_vente_id":"2","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'
HTTP/1.1 200 OK
Content-Type: application/json

{"id":6,"numero_commande":"CMD-20261215165551-4DE079DE72","client_id":4,"point_vente_id":2,"date_commande":"2026-12-15","montant_total":"18000","montant_reduction":"0","montant_net":"18000","statut":"validated"}

$ curl -i -X DELETE http://localhost:8000/api/v1/commandes/6
HTTP/1.1 204 No Content
(0 octet de corps)

$ curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d 'pas-du-json'
HTTP/1.1 400 Bad Request
{"erreur":"Corps JSON invalide"}

$ curl -i -X PUT http://localhost:8000/api/v1/commandes/99999 \
  -H "Content-Type: application/json" -d '{"client_id":4,"point_vente_id":2,"montant":1}'
HTTP/1.1 404 Not Found
{"erreur":"Commande introuvable."}

$ curl -i -X DELETE http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
{"erreur":"Commande introuvable."}

$ curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d '{"client_id":4,"point_vente_id":2,"montant":1,"statut":"inconnu"}'
HTTP/1.1 400 Bad Request
{"erreur":"Statut invalide."}
```

Vérification web/API partagée : après connexion admin (`POST /login` avec jeton CSRF), `GET /commandes` affiche `CMD-20261215165551-4DE079DE72` et `15 000,00` après le POST, puis `18 000,00` après le PUT, et le numéro disparaît après le DELETE. La liste API repasse à `[]`.

Le format du MD est adapté au schéma réel : `client` accepte aussi un identifiant numérique, `montant` alimente `montant_total`, `date_cmd` alimente `date_commande`, et `en_attente`/`payee` sont traduits en `draft`/`validated` pour respecter le `CHECK` SQLite. Les données de test ont été retirées de `app/database/papergest.sqlite` après vérification.

### Partie 5 — Validation (400)

```
$ curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"client : obligatoire"}

$ curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"4","point_vente_id":"2","montant":-5,"statut":"en_attente","date_cmd":"2026-12-15"}'
HTTP/1.1 400 Bad Request
{"erreur":"montant : entier positif attendu"}

$ curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"4","point_vente_id":"2","montant":15000,"statut":"inconnu","date_cmd":"2026-12-15"}'
HTTP/1.1 400 Bad Request
{"erreur":"statut : statut invalide"}

$ curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"4","point_vente_id":"2","montant":15000,"statut":"en_attente","date_cmd":"15-12-2026"}'
HTTP/1.1 400 Bad Request
{"erreur":"date_cmd : format AAAA-MM-JJ attendu"}
```

`Commande::valider()` est la méthode commune (modèle) : elle vérifie `client` obligatoire, `montant` entier/nombre positif, `statut` dans une liste autorisée et `date_cmd` au format `AAAA-MM-JJ` (avec `checkdate`). Elle est appelée dans l'API v1 (`POST`/`PUT`) qui répond `400` avec le format imposé `{"erreur":"champ : message"}`, et dans le formulaire web (`CommandePageController::store()`), qui réutilise le même message de règle métier. Une règle modifiée dans `valider()` s'applique donc aux deux points d'entrée.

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

## 3b. Partie 6 — Exercice : changements compatibles ou cassants (réponses)

1. **Ajouter le champ `email` dans la réponse.** → **Compatible.** Les anciens clients qui ne l’utilisent pas peuvent continuer comme avant ; on a juste ajouté une info en plus.
2. **Renommer `date_cmd` en `date_commande`.** → **Casant.** Ceux qui cherchent `date_cmd` ne la retrouvent plus, donc leur code peut se casser.
3. **Passer `montant` de `15000` à `{ "valeur": 15000, "devise": "MGA" }`.** → **Casant.** Avant c’était un nombre, maintenant c’est un objet : un client qui attend un nombre va avoir des soucis.
4. **Ajouter un paramètre facultatif `?statut=payee` sur la liste.** → **Compatible.** Si on ne l’envoie pas, ça peut marcher comme avant ; c’est juste une option en plus.
5. **Entourer la liste d’un objet `{ "data": [...] }`.** → **Casant.** La forme change (on avait une liste directe, maintenant un objet qui contient la liste) : les clients qui lisent la liste directement vont tomber.
6. **Faire renvoyer `404` au lieu de `200` avec une liste vide.** → **Casant.** Le code de retour et le sens changent : un client qui pensait “200 = pas de résultat” peut mal gérer l’erreur ou croire qu’il y a un problème.

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` (un tableau JSON vide), avec le code `200` et `Content-Type: application/json`. Oui, c'est du JSON parfaitement valide : un client peut faire `JSON.parse()` et obtenir un tableau vide, sans cas spécial.

**Comparaison page `/commandes` vs réponse JSON :** la page HTML exige une connexion (303 vers `/login`) et enrichit les données (noms, filtres, actions) ; la v1 est publique et renvoie uniquement les colonnes brutes de la table, sans HTML ni mise en forme.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que la v2 réutilise le même modèle (`Commande`) et les mêmes requêtes/données brutes ; seule la couche de présentation change (présentateur v2) et l’enveloppe/réponse (contrôleur v2). Le SQL reste centralisé dans le modèle.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans `App\Models\Commande::valider()` (source partagée). Les API v1/v2 et le formulaire web l’utilisent déjà, donc en général **1 fichier principal** (plus les ajustements de messages/formats dans les contrôleurs seulement si le format d’erreur change par version).

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Ajouter un paramètre facultatif `?statut=...` sur la liste (filtrage optionnel) est compatible si l’absence du paramètre garde le comportement actuel. On ne l’a pas fait en v1 pour respecter le cahier du TP (garder v1 inchangée côté comportement demandé) et introduire les évolutions dans la v2.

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
| 3 | `Flight::json()` n'arrête pas l'exécution | `return;` conservé après `Reponse::erreur(...)` dans `lire()` |
| 3 | Le 405 par défaut renvoyait du HTML | `Flight::map('methodNotFound', ...)` ajouté avec l'en-tête `Allow` |
| 4 | Les statuts du MD violaient le `CHECK` SQLite | Alias `en_attente`→`draft` et `payee`→`validated` |
| 4 | Risque de committer des données de test | `git checkout -- app/database/papergest.sqlite` après les curl |
| 5 | Le formulaire web ne porte pas les mêmes champs que l'API (lignes/prix calculé) | `valider()` couvre les champs communs (client/montant/statut/date) ; le web l'appelle pour le client et garde ses contrôles métier (point de vente, lignes, idempotence) |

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


