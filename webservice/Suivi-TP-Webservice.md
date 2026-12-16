# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004264 / ETU004067
**Classe / promotion** : P18 B
**Dépôt Git** : (https://github.com/SariakaOmg/ProjetPapeterie.git)

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Termine | 15mn| e690cf0|
| 1 | Isoler le modèle | Termine |5mn|c55f0e0|
| 2 | Première route API v1 | Termine | 15mn |5ed2210|
| 3 | Codes HTTP et erreurs JSON | À faire | | |
| 4 | POST, PUT, DELETE | À faire | | |
| 0 | Préparation | En cours | 15mn| e690cf0|
| 1 | Isoler le modèle | À faire |5mn|c55f0e0|
| 2 | Première route API v1 | À faire | | |
| 3 | Codes HTTP et erreurs JSON | termine | 15mn| 453b36b|
| 4 | POST, PUT, DELETE | termine |15mn | f7a7812|
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```

curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
X-API-Version: 1
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

[{"id":1,"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"},{"id":2,"client":"Rabe","montant":20000,"statut":"en_attente","date_cmd":"2026-12-16"}]


(commande + réponse)
```

### Partie 3 — 404 JSON

```
curl -i http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
X-API-Version: 1
Deprecation: true
Content-Type: application/json

{"erreur":"Commande non trouvee"}

(commande + réponse)
```

### Partie 4 — POST / PUT / DELETE

```
# POST (création) -> 201
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
# HTTP/1.1 201 Created
# Location: /api/v1/commandes/3
# {"id":3,"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}

# PUT (modification) -> 200
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":18000,"statut":"livrée","date_cmd":"2026-12-15"}'
# HTTP/1.1 200 OK
# {"id":1,"client":"Rakoto","montant":18000,"statut":"livrée","date_cmd":"2026-12-15"}

# DELETE (suppression) -> 204
curl -i -X DELETE http://localhost:8000/api/v1/commandes/2
# HTTP/1.1 204 No Content

(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}'
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"client : obligatoire"}

(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=en_attente"
HTTP/1.1 200 OK
X-API-Version: 2
Content-Type: application/json

{"data":[{"id":3,"client":"Rakoto","montant":{"valeur":15000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-15"}],"meta":{"page":1,"limite":5,"total":1}}

(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
curl -i http://localhost:8000/api/v1/commandes | head -n 12
HTTP/1.1 200 OK
X-API-Version: 1
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Un client existant qui ignore les champs inconnus continue de lire les champs déjà utilisés|
| 2 | Renommer `date_cmd` en `date_commande` |Cassant |Les clients qui lisent date_cmd ne trouvent plus le champ attendu |
| 3 | Passer `montant` à un objet `{valeur, devise}` |Cassant |Le type change (nombre → objet) : un client qui attend un entier ne peut plus lire montant comme avant |
| 4 | Ajouter le paramètre facultatif `?statut=` |Compatible|Sans ce paramètre, la requête et la réponse restent identiques pour les clients existants|
| 5 | Entourer la liste d'un objet `{ "data": [...] }` |Cassant |Un client qui attend un tableau JSON à la racine échoue s’il ne lit pas data|
| 6 | Renvoyer 404 au lieu d'une liste vide |Cassant|Un client qui traite 200 + [] comme “aucun résultat” interprétera 404 comme une erreur|

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

L'API renvoie `[]` (un tableau vide) avec `HTTP/1.1 200 OK` et `Content-Type: application/json`. Oui, c'est du JSON valide (une liste vide), car `CommandeModel::lister()` retourne un tableau PHP vide.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Le SQL est centralisé dans `app/models/CommandeModel.php` (`lister/compter/trouver/creer/modifier/supprimer`). Les contrôleurs v1 et v2 appellent le même modèle ; seule la couche de présentation change (`CommandePresenterV1/V2`), donc une seule source de vérité pour la base.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans `app/models/CommandeModel.php::valider()` uniquement. **1 fichier** est concerné, car l'API v1, l'API v2 et le formulaire web réutilisent tous cette même méthode.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le **n°5 (filtre `?statut=...`)** : c'est un paramètre optionnel compatible (sans lui, le comportement reste identique). On ne l'a pas ajouté à la v1 pour la garder figée (non-régression) et regrouper les changements de contrat dans la v2.

---
## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Oui | |
| Un élément | Oui | |
| Élément inexistant (404) | Oui | |
| Création | Oui | (corps/201 identiques ; en-têtes de dépréciation ajoutés en partie 8, attendu) |
| Validation (400) | Oui | (format message conservé : `{"erreur":"champ : message"}`) |
| Suppression | Oui | (statut 204 conservé) |

---
## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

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


