# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) |mimikely352-ship-it|
| ETU 1 (numéro étudiant du membre 1) | ETU004264 |
| Membre 2 (nom, prénom) | SariakaOmg |
| ETU 2 (numéro étudiant du membre 2) | ETU004067 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet | Papier&Plume |
| Adresse du dépôt Git | https://github.com/SariakaOmg/ProjetPapeterie.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`
---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 2026-12-08 |
| 2 | Environnement installé | Terminé | 2026-12-07 |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-08 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-07 |
| 5 | Modèle de données et base SQLite | Terminé | 2026-12-07 |
| 6 | Première entité de bout en bout (clients) | Terminé | 2026-12-08 |
| 7 | Authentification et rôles | Terminé | 2026-12-08 |
| 8 | Maquettes et retours visuels | Terminé | 2026-12-08 |
| 9 | Jalon de fin de séance | Terminé | 2026-09-08 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …
- conception de base [ ETU004264 et ETU004067 ]

- Controller:
    - User Controller : [ ETU004264 ]
    - User Model : [ ETU004264 ]
    - Route : [ ETU004264 ]
    - Order Model : [ ETU004264 ]
    - Order Controller : [ ETU004264 ]
    
- Recherche de tous les pages qu'on a besoin et Mise en place de l'architecture de ces pages (userflow) [ ETU004067 ]
- Maquette de chaque page dans le views [ ETU004067 ]
- Codage des pages / lier avec les controllers les donnees affichees : [ ETU004067 ]
- Protection des pages selon le rôle : [ ETU004067 ]
- Contrôle des droits sur chaque route : [ ETU004067 ]

**Difficultés rencontrées :** 
    - Connexion a la base
    - la gestion des roles

----

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.35)
- [x] Composer installé (version : 2.2.26)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …
    - Difficultes: 
        - version de php < 8.2 
        - pas de composer

    - Solution: 
        - installer php 8.3
        - installer composer
---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
…
- D'abord : l'utilisateur fait une action par exemple appeler sur un bouton
- puis cette action est lié a une route, qui ensuite appelle une fonction dans le controller. Cette fonction utilise une fonction dans model pour pouvoir utiliser la base.
- Enfin, la base renvoie les reponses de la fonction model qui a ete appele pour avoir la reponse de controller et envoie cette reponse vers le view qui va etre afficher dans le navigateur
---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|--------|----------|-------------|--------------|----------------|
| Consulter le catalogue public | Oui | Oui | Oui | Oui |
| Gérer les commandes | Non | Créer et modifier ses propres commandes | Non | Consulter les commandes récentes et leur historique |
| Gérer les produits, le stock, les promotions et les collections | Non | Non | Oui | Non |
| Gérer les comptes du personnel et la corbeille | Non | Non | Non | Oui : créer, restaurer et supprimer définitivement |
| Modifier son profil | Non | Oui | Oui | Non |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Quelle différence entre authentification et autorisation ? Où vérifier les droits ? | L’authentification vérifie l’identité du compte lors de la connexion. L’autorisation décide ensuite quelles pages et actions ce compte peut utiliser. Dans le projet, les routes protégées vérifient le rôle côté serveur avec `RoleGuard`, et les commandes employé sont limitées à leur propriétaire. | [OWASP, Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) ; `app/middleware/RoleGuard.php`, `app/routes.php` |
| Comment stocker et vérifier un mot de passe ? | Le mot de passe ne doit pas être enregistré en clair. Le projet utilise `password_hash()` pour enregistrer une empreinte, puis `password_verify()` à la connexion. Ces fonctions évitent de comparer ou de stocker le mot de passe lui-même. | [Manuel PHP, password_hash()](https://www.php.net/manual/en/function.password-hash.php) et [password_verify()](https://www.php.net/manual/en/function.password-verify.php) ; `app/models/UserModel.php` |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [ ] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**
- users : cle
- customers: cle
- categories: cle
- products: cle
- orders: cle
- order_lines: cle
- collections: cle
- product_collections: cle
- promotions: cle
- product_promotions: cle
- remises: cle
- order_line_remises: cle
…

**Difficultés rencontrées :** …
    - La definition des tables
    - syntaxe

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 2026-12-09 | ETU004264 |
| Pagination | [x] | 2026-12-09 | ETU004067 |
| Détail | [x] | 2026-12-09 |les deux |
| Page 404 pour un identifiant inexistant | [x] | 2026-12-11 | les deux |
| Formulaire de création avec validation côté serveur | [x] | 2026-12-09 | les deux |
| Modification | [x] | 2026-12-09 | ETU004067 |
| Suppression avec confirmation | [x] | 2026-12-09 | ETU004067 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**
- dans middleware/Roleguard: la gestion des authorisations des roles
- dans models: function pour acceder a la base
- dans controllers: appels des methodes des models
- dans services: la gestion des erreurs dans l'inscription(ex: le hashage du mot de passe, le nombre de chiffres valide pour le telephone,...)
…

---

## Étape 7 : Authentification et rôles

| Fonction    | Fait | Date          | Réalisé par (ETU 1, ETU 2 ou les deux) |
|-------------|------|---------------|---|
| Inscription | [x]  | 2026-12-08    | ETU004264 |
| Connexion avec mot de passe haché | [x] | 2026-12-08 | ETU004264 |
| Déconnexion | [x] | 2026-12-08 | ETU004264 |
| Protection des pages selon le rôle | [x] | 2026-12-08 | ETU004067|
| Contrôle des droits sur chaque route | [x] |2026-12-08 |ETU004067|

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**
Exemple: Dans le cote admin, supprimer un employe ou gestionnaire
Resultat: le systeme demande a l'user de cocher la case pour valider la suppression
…

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …
Couleur: derivee du violet (pour tous les genres: feminin, masculin)
Polices: 
    - DM Sans: pour le texte,titre et les boutons
    - Playfair Display: pour les styles de texte comme "mille possibles"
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
| 2026-12-08 | 15 min | Installation de l’environnement, cahier des charges et base SQLite préparés. | Continuer l’application avec FlightPHP. | reseau wifi qui rame,  |
| 2026-12-08 | 2 jours | Binôme organisé, première page Flight, authentification, rôles et maquettes avancés. | Terminer le parcours client et vérifier les accès. | repartition des taches |
| 2026-12-09 | 2 heures | Liste, détail, pagination, formulaires et modification des clients réalisés. | Ajouter la page 404 et compléter les vérifications. |  |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | backend |
| Membre 2 | frontend |

---

## Bilan du binôme

**Points réussis :** …
    - connexion
    - gestion des roles
    - pagination
    - liste/filtrage/tri 
    - suppression/modification
    - details
    - profil

**Difficultés principales du projet :** 
    - La gestion des roles(quel ecran affiche pour quel type de roles?)
    - faire les authorisations


**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** 
    - connexion de flight mvc avec sqlite
    - quelles sont les differences entre le controller et les routes
    - comment sont les syntaxes a utiliser pour les insertions, select,... dans les models et Controller
    - comment passer les elements du post et get

**Points à reprendre avec l'enseignant :**
    - La gestion des roles
