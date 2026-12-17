# API PaperShop (REST)

Ce doc explique les API de l’app (FlightPHP, base SQLite). Le modèle est le même partout, seul ce qu’on renvoie (format) change selon la version.

## Base URL

- En local (exemple) : `http://localhost:8000`

## Les versions

| Version | Préfixe | État |
|--------|---------|------|
| v1 | `/api/v1` | **Dépréciée** (on le signale avec des en-têtes HTTP) |
| v2 | `/api/v2` | **Stable** (à utiliser) |

---

## v1 — Dépréciation et dates

À chaque réponse v1, on ajoute ces en-têtes :

- `Deprecation: true`
- `Sunset: Wed, 30 Jun 2027 23:59:59 GMT`
- `Link: </api/v2>; rel="successor-version"`

**Quand** : la v1 est déjà marquée dépréciée. **Retrait prévu** le 30 juin 2027 23:59:59 GMT (`Sunset`). Après ça, la v1 peut être coupée, donc il vaut mieux passer en v2.

---

## Commandes (v1)

### Routes

| Verbe | Route | À quoi ça sert | Réponses possibles |
|-------|-------|----------------|--------------------|
| GET | `/api/v1/commandes` | Liste des commandes (format v1) | 200 |
| GET | `/api/v1/commandes/{id}` | Voir une commande | 200, 404 |
| POST | `/api/v1/commandes` | Créer une commande | 201 (+ `Location`), 400 |
| PUT | `/api/v1/commandes/{id}` | Modifier une commande | 200, 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Supprimer une commande | 204, 404 |

### Erreur en v1

On renvoie toujours quelque chose comme ça :

```json
{ "erreur": "message" }
```

Exemples : route ou ressource introuvable, JSON pas bon, erreur de validation, etc.

### Exemples curl

**Lister**

```bash
curl -i http://localhost:8000/api/v1/commandes
```

Exemple de réponse (tableau JSON) :

```json
[
  {
    "id": 1,
    "numero_commande": "CMD-...",
    "client_id": 1,
    "point_vente_id": 1,
    "date_commande": "2026-12-15 00:00:00",
    "montant_total": "15000.00",
    "montant_reduction": "0.00",
    "montant_net": "15000.00",
    "statut": "draft"
  }
]
```

**Voir une commande**

```bash
curl -i http://localhost:8000/api/v1/commandes/1
```

**Si elle n’existe pas (404)**

```bash
curl -i http://localhost:8000/api/v1/commandes/99999
```

**Créer (exemple)**

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"point_vente_id":1,"montant_total":15000,"statut":"draft","date_commande":"2026-12-15"}'
```

Si ça marche : `201 Created`, en-tête `Location: /api/v1/commandes/{id}`, et le JSON de la commande en format v1.

**Modifier**

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"point_vente_id":1,"montant_total":18000,"statut":"validated","date_commande":"2026-12-15"}'
```

**Supprimer**

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
```

Si ça marche : `204 No Content` (pas de corps).

---

## Commandes (v2)

### Routes

| Verbe | Route | À quoi ça sert | Réponses possibles |
|-------|-------|----------------|--------------------|
| GET | `/api/v2/commandes` | Liste avec pagination/filtre, réponse dans `data` + `meta` | 200 |
| GET | `/api/v2/commandes/{id}` | Voir une commande (dans `data`) | 200, 404 |
| POST | `/api/v2/commandes` | Créer une commande | 201 (+ `Location`), 400 |
| PUT | `/api/v2/commandes/{id}` | Modifier une commande | 200, 400, 404 |
| DELETE | `/api/v2/commandes/{id}` | Supprimer une commande | 204, 404 |

### Paramètres pour la liste (GET `/api/v2/commandes`)

- `page` (nombre, par défaut `1`, au moins 1)
- `limite` (nombre, par défaut `10`, entre 1 et 100)
- `statut` (optionnel) : on accepte des alias comme `en_attente`, `payee`, `livree`, `annulee` (et parfois les valeurs internes selon ce qu’on envoie).

Exemple de réponse liste :

```json
{
  "data": [
    {
      "id": 1,
      "client": "Nom Prénom",
      "montant": { "valeur": 15000, "devise": "MGA" },
      "statut": "en_attente",
      "date_commande": "2026-12-15"
    }
  ],
  "meta": { "page": 1, "limite": 10, "total": 42 }
}
```

### Erreur en v2

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Données invalides.",
    "champs": { "client": "obligatoire" }
  }
}
```

D’autres codes peuvent apparaître (par exemple `NOT_FOUND`, `INVALID_JSON`, `INVALID`).

### Exemples curl

**Lister (page + limite + statut)**

```bash
curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"
```

**Voir une commande**

```bash
curl -s http://localhost:8000/api/v2/commandes/1
```

**Créer (exemple)**

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"point_vente_id":1,"montant_total":15000,"statut":"draft","date_commande":"2026-12-15"}'
```

**Exemple d’erreur de validation**

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":"","point_vente_id":1}'
```

---

## Différences v1 vs v2 (rappel)

| # | Sujet | v1 | v2 |
|---|--------|----|----|
| 1 | Liste | Tableau JSON `[...]` | Objet `{ "data": [...], "meta": {...} }` |
| 2 | Date | `date_commande` souvent avec l’heure (selon v1) | `date_commande` en `AAAA-MM-JJ` |
| 3 | Montant | Plusieurs champs (ex. `montant_total`, etc.) | `montant: { "valeur": <entier>, "devise": "MGA" }` |
| 4 | Pagination | Pas de pagination | `?page=&limite=` + `meta.page/meta.limite/meta.total` |
| 5 | Filtre liste | Pas prévu | `?statut=` (avec alias métier) |
| 6 | Erreurs | `{ "erreur": "..." }` | `{ "erreur": { "code, message, champs } }` |

En v2, `client` est une chaîne (nom/prénom si on les a). En v1, on garde le format actuel du présentateur v1.

---

## Comment passer de v1 à v2 (en 5 lignes)

1. Remplace les appels `/api/v1/...` par `/api/v2/...` et prends au sérieux les en-têtes de dépréciation.
2. Pour les listes, prends `data` au lieu du tableau direct, et utilise `meta` pour paginer.
3. Pour le montant, lis `montant.valeur` (et `montant.devise`) au lieu des anciens champs.
4. Utilise `date_commande` en jour (`AAAA-MM-JJ`) côté v2.
5. Pour les erreurs, lis `erreur.code`, `erreur.message`, `erreur.champs` pour afficher le détail champ par champ.
