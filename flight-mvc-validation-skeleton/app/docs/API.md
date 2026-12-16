# Documentation API — Commandes

Base URL : `http://localhost:8000`

## 1. Routes v1 (`/api/v1`)

| Verbe | Adresse | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v1/commandes` | Liste toutes les commandes | `200` succès ; `500` erreur interne |
| GET | `/api/v1/commandes/{id}` | Retourne une commande par identifiant | `200` succès ; `400` identifiant invalide ; `404` commande non trouvée |
| POST | `/api/v1/commandes` | Crée une commande | `201` créé (+ en-tête `Location`) ; `400` JSON invalide ou validation échouée |
| PUT | `/api/v1/commandes/{id}` | Modifie une commande existante | `200` succès ; `400` identifiant/JSON/validation invalide ; `404` commande non trouvée |
| DELETE | `/api/v1/commandes/{id}` | Supprime une commande | `204` supprimé (sans corps) ; `400` identifiant invalide ; `404` commande non trouvée |

> Erreur route API inconnue : `404` JSON (`{"erreur":"Route introuvable"}`).

### Exemples v1

#### GET /api/v1/commandes
```bash
curl -i http://localhost:8000/api/v1/commandes
```
```http
HTTP/1.1 200 OK
Content-Type: application/json

[
  {
    "id": 1,
    "client": "Rakoto",
    "montant": 15000,
    "statut": "en_attente",
    "date_cmd": "2026-12-15"
  }
]
```

#### GET /api/v1/commandes/{id}
```bash
curl -i http://localhost:8000/api/v1/commandes/1
```
```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "id": 1,
  "client": "Rakoto",
  "montant": 15000,
  "statut": "en_attente",
  "date_cmd": "2026-12-15"
}
```

#### GET /api/v1/commandes/{id} (introuvable)
```bash
curl -i http://localhost:8000/api/v1/commandes/99999
```
```http
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande non trouvee"}
```

#### POST /api/v1/commandes
```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
```
```http
HTTP/1.1 201 Created
Content-Type: application/json
Location: /api/v1/commandes/2

{
  "id": 2,
  "client": "Rakoto",
  "montant": 15000,
  "statut": "en_attente",
  "date_cmd": "2026-12-15"
}
```

#### PUT /api/v1/commandes/{id}
```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":18000,"statut":"livrée","date_cmd":"2026-12-15"}'
```
```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "id": 1,
  "client": "Rakoto",
  "montant": 18000,
  "statut": "livrée",
  "date_cmd": "2026-12-15"
}
```

#### DELETE /api/v1/commandes/{id}
```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
```
```http
HTTP/1.1 204 No Content
```

#### Erreur de validation v1 (exemple)
```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}'
```
```http
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"montant : entier positif attendu"}
```

## 2. Routes v2 (`/api/v2`)

| Verbe | Adresse | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v2/commandes` | Liste paginée/filtrable des commandes (`?page=1&limite=10&statut=...`) | `200` succès ; `400` paramètre invalide ; `500` erreur interne |
| GET | `/api/v2/commandes/{id}` | Retourne une commande (format v2) | `200` succès ; `400` identifiant invalide ; `404` commande non trouvée |
| POST | `/api/v2/commandes` | Crée une commande | `201` créé (+ en-tête `Location`) ; `400` JSON invalide ou validation échouée |
| PUT | `/api/v2/commandes/{id}` | Modifie une commande existante | `200` succès ; `400` identifiant/JSON/validation invalide ; `404` commande non trouvée |
| DELETE | `/api/v2/commandes/{id}` | Supprime une commande | `204` supprimé (sans corps) ; `400` identifiant invalide ; `404` commande non trouvée |

### Exemples v2

#### GET /api/v2/commandes
```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=10&statut=payee"
```
```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": [
    {
      "id": 1,
      "client": "Rakoto",
      "montant": { "valeur": 15000, "devise": "MGA" },
      "statut": "payee",
      "date_commande": "2026-12-15"
    }
  ],
  "meta": { "page": 1, "limite": 10, "total": 42 }
}
```

#### GET /api/v2/commandes/{id}
```bash
curl -i http://localhost:8000/api/v2/commandes/1
```
```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": {
    "id": 1,
    "client": "Rakoto",
    "montant": { "valeur": 15000, "devise": "MGA" },
    "statut": "payee",
    "date_commande": "2026-12-15"
  }
}
```

#### POST /api/v2/commandes
```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
```
```http
HTTP/1.1 201 Created
Content-Type: application/json
Location: /api/v2/commandes/2

{
  "data": {
    "id": 2,
    "client": "Rakoto",
    "montant": { "valeur": 15000, "devise": "MGA" },
    "statut": "en_attente",
    "date_commande": "2026-12-15"
  }
}
```

#### PUT /api/v2/commandes/{id}
```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'
```
```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": {
    "id": 1,
    "client": "Rakoto",
    "montant": { "valeur": 18000, "devise": "MGA" },
    "statut": "payee",
    "date_commande": "2026-12-15"
  }
}
```

#### DELETE /api/v2/commandes/{id}
```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/1
```
```http
HTTP/1.1 204 No Content
```

#### Erreur de validation v2 (exemple)
```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}'
```
```http
HTTP/1.1 400 Bad Request
Content-Type: application/json

{
  "erreur": {
    "code": "VALIDATION",
    "message": "Données invalides",
    "champs": {
      "client": "obligatoire",
      "montant": "entier positif attendu"
    }
  }
}
```

## 3. Différences v1 / v2

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ date | `date_cmd` | `date_commande` |
| 3 | Forme du montant | `15000` | `{ "valeur": 15000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=payee` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |

## 4. Calendrier de dépréciation (v1)

| Événement | Date | Détail |
|---|---|---|
| Dépréciation de la v1 | 2026-12-16 | La v1 reste fonctionnelle mais renvoie `Deprecation: true` et `Link` vers `/api/v2/...` |
| Sunset (retrait v1) | 2027-03-16 | Date annoncée par l'en-tête `Sunset: Tue, 16 Mar 2027 00:00:00 GMT` ; après cette date la v1 peut être retirée |

## 5. Migration v1 -> v2 (conseil client)

1. Remplacer la base d'URL `/api/v1` par `/api/v2`.
2. Lire les listes via `response.data` (et non le tableau racine) ; utiliser `meta` pour la pagination.
3. Remplacer `date_cmd` par `date_commande`.
4. Lire le montant via `montant.valeur` (et `montant.devise` si besoin).
5. Adapter la gestion d'erreurs au format `{erreur:{code,message,champs}}`.
