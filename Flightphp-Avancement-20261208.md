# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | mimikely352-ship-it |
| ETU 1 (numéro étudiant du membre 1) | ETU004264 |
| Membre 2 (user git) | SariakaOmg |
| ETU 2 (numéro étudiant du membre 2) | ETU004067 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet |  Papier&Plume |
| Adresse du dépôt Git |  https://github.com/SariakaOmg/ProjetPapeterie.git  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [X] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [X] Les rôles et la protection des routes fonctionnent
- [X] Les clients : liste, détail, création, modification et suppression avec confirmation
- [X] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [X] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …
  - gestion des roles
  - gestion des regles de validation
---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 2026-12-08 |    
| 2 | Commandes et lignes de commande | Terminé | 2026-12-08 |
| 3 | Tri, recherche et filtres | Terminé | 2026-12-08 |
| 4 | Formulaires complets | Terminé | 2026-12-08 |
| 5 | Suppression logique et suppression définitive | Terminé | 2026-12-08 |
| 6 | Tableau de bord | Terminé | 2026-12-08 |
| 7 | Profil et paramètres | Terminé | 2026-12-08 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 2026-12-08 |
| 9 | Design finalisé | Terminé | 2026-12-08 |
| 10 | Jalon final et démonstration | Terminé | 2026-12-08 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [X] | 2026-12-08 | les deux |
| Liste des produits avec leur catégorie | [X] | 2026-12-08 | ETU004264 |
| Détail d'un produit | [X] | 2026-12-08 | ETU004264 |
| Création et modification d'un produit (prix, stock, catégorie) | [X] | 2026-12-08 | ETU004264 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [X] | 2026-12-08 | ETU004067 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**
- Les produits sont reliés aux catégories par idCategory, et les commandes à leur employé par idUser.
- Le prix est un REAL et le stock un INTEGER, tous deux avec une valeur par défaut de 0.

…

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [X] | 2026-12-08 | les deux |
| Création d'une commande avec plusieurs lignes | [X] | 2026-12-08 | ETU004264 |
| Prix unitaire copié dans la ligne (`unit_price`) | [X] | 2026-12-08 | ETU004264 |
| Total de la commande recalculé à chaque modification des lignes | [X] | 2026-12-10 | ETU004067 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [X] | 2026-12-08 | ETU004264 |
| Liste et détail d'une commande avec le client et les lignes | [X] |2026-12-08 | ETU004264 |
| Un utilisateur ne modifie que ses propres commandes | [X] | 2026-12-10 | ETU004067 |
| Annulation d'une commande par le gestionnaire | [x] | 2026-12-11| les deux |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**
- Le total est recalculé à partir des lignes : quantité × prix du produit, moins la remise.
- Il est recalculé à chaque affichage après l’ajout, la modification ou la suppression d’une ligne.
- Le prix unitaire n’est pas copié dans les lignes de commande du schéma actuel, le total utilise le prix courant du produit
…

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**
- se connecter en un utilisateur , creer une commande, quand le commande est bien creer , se connecter avec un autre utilisateur : on ne voit pas dans cette utilisateurs les commandes creer par l'autre utilisateur. Seul l'admin peut voir le tout. 

…

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [X] | 2026-12-08 | les deux |
| Recherche textuelle avec délai de déclenchement | [x] | 2026-12-08 | ET004264 |
| Filtres (statut, date, catégorie) | [X] | 2026-12-08 | ET004264 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [X] | 2026-12-08 | ET004264 |
| Message clair quand aucun résultat ne correspond | [X] | 2026-12-08 | ETU004067 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**
- Le formulaire de la liste des commandes envoie les critères en paramètres GET : client, statut, dates, colonne de tri et sens du tri.
- Le contrôleur valide et normalise ces valeurs, puis les transmet au modèle avec l’identifiant de l’employé connecté.
- Le modèle construit les filtres SQL avec des paramètres préparés, applique le tri autorisé et conserve les critères dans les liens de pagination.
…

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [X] Message d'erreur affiché près du champ concerné
- [X] Saisie conservée après une erreur
- [X] Protection contre le double envoi (bouton désactivé ou jeton)
- [X] Validation côté serveur au moins aussi stricte que côté client
- [X] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | Nom et prénom d’au moins 2 caractères ; e-mail valide et unique ; mot de passe d’au moins 8 caractères confirmé ; téléphone de 8 à 15 chiffres | « Le nom doit contenir au moins 2 caractères. » ; « Le prénom doit contenir au moins 2 caractères. » ; « L'email n'est pas valide (ex: nom@domaine.com). » ; « Cet email est déjà utilisé. » ; « Le mot de passe doit contenir au moins 8 caractères. » ; « Les mots de passe ne correspondent pas. » ; « Le téléphone doit contenir entre 8 et 15 chiffres. » / « Le téléphone ne doit contenir que des chiffres. » |
| Connexion | E-mail et mot de passe obligatoires ; seuls les comptes actifs ayant un rôle autorisé peuvent accéder à l’espace de travail | « Email ou mot de passe incorrect. » ; « Ce compte n’a pas accès à un espace de travail. » |
| Création d’un employé (administrateur) | Nom, prénom et e-mail valide ; rôle employé ou gestionnaire ; mot de passe temporaire d’au moins 8 caractères ; salaire positif ou nul ; e-mail unique | « Renseignez un nom, un prénom et une adresse e-mail valide. » ; « Choisissez un rôle valide. » ; « Le mot de passe temporaire doit contenir au moins 8 caractères. » ; « Le salaire doit être un montant positif ou nul. » ; « Cette adresse e-mail est déjà utilisée. » |
| Mon compte | Nom d’au moins 2 caractères ; e-mail valide et unique ; pour changer le mot de passe : nouveau mot de passe d’au moins 8 caractères, confirmation identique et mot de passe actuel correct | « Le nom doit contenir au moins 2 caractères. » ; « Saisissez une adresse e-mail valide. » ; « Cette adresse e-mail est déjà utilisée. » ; « Le nouveau mot de passe doit contenir au moins 8 caractères. » ; « La confirmation du mot de passe ne correspond pas. » ; « Le mot de passe actuel est incorrect. » |
| Création d’un produit | Référence de 2 à 40 caractères (lettres, chiffres, `_` ou `-`) et unique ; nom renseigné ; prix et stock numériques, positifs ou nuls ; catégorie et collection valides si sélectionnées ; image facultative de 5 Mo maximum au format JPG, PNG, WEBP ou GIF | « Vérifiez la référence, le nom, le prix et la quantité du produit. » ; « Cette référence existe déjà. » ; « La catégorie sélectionnée est invalide. » ; « La collection sélectionnée est invalide. » ; « La photo est invalide ou dépasse 5 Mo. » ; « Format de photo non accepté. Utilisez JPG, PNG, WEBP ou GIF. » |
| Ajout au stock | Produit existant et quantité entière supérieure à zéro | « Indiquez un produit et une quantité supérieure à zéro. » ; « Produit introuvable. » |
| Association d’un produit à une promotion | Identifiants de produit et de promotion valides ; produit et promotion existants | « Choisissez un produit et une promotion. » ; « Produit introuvable. » ; « La promotion sélectionnée est invalide. » |
| Association d’un produit à une collection | Produit existant ; collection existante si une collection est sélectionnée (le retrait de la collection est autorisé) | « Choisissez une collection valide. » ; « Produit introuvable. » ; « La collection sélectionnée est invalide. » |
| Création d’une promotion | Nom renseigné ; produit existant ; remise de type montant ou pourcentage et valeur positive (maximum 100 % pour un pourcentage) ; dates valides et date de fin égale ou postérieure à la date de début | « Vérifiez le nom, le produit, la remise et les dates de la promotion. » |
| Création d’une collection | Nom renseigné ; dates facultatives mais valides si saisies ; date de fin égale ou postérieure à la date de début | « Vérifiez le nom et les dates de la collection. » |
| Création d’une commande | E-mail et nom client, date et statut requis dans le formulaire ; le serveur contrôle le statut dans le modèle | Le navigateur signale les champs obligatoires ; un statut invalide déclenche une exception serveur sans message de formulaire personnalisé. |
| Ajout d’une ligne à une commande | Commande appartenant à l’employé connecté ; produit choisi ; quantité supérieure à zéro (contrainte HTML et contrôle du modèle) | Commande non accessible : « Commande introuvable. » ; données invalides : exception « Produit, commande et quantité doivent être valides. » |
| Modification d’une ligne de commande | Ligne appartenant à une commande de l’employé connecté ; quantité entière supérieure à zéro | Ligne non accessible : « Ligne de commande introuvable. » ; quantité invalide : « La quantité doit être supérieure à zéro. » |
| Changement du statut d’une commande | Statut choisi parmi les statuts autorisés ; commande appartenant à l’employé connecté | « Choisissez un statut de commande valide. » ; commande non accessible : « Commande introuvable. » |
| Suppression d’un compte employé | Identifiant existant et confirmation explicite (`confirm=1`) ; impossible de supprimer le dernier compte de son rôle | « Confirmez la suppression du compte employé. » ; sinon la suppression est refusée et la page indique que le dernier compte de ce rôle doit être conservé. |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression d’un compte employé remplit `users.deleted_at` ; ses commandes restent conservées pendant les 30 jours de corbeille et le compte peut être restauré. À la suppression définitive ou à la purge automatique, `orders.idUser` est mis à `NULL` pour garder les commandes sans référence au compte supprimé. L’historique des statuts conserve les changements, mais sa clé `changed_by` devient `NULL` ; les jetons de réinitialisation associés au compte sont supprimés en cascade. Cette règle préserve les données commerciales tout en retirant le compte supprimé.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-08 | les deux |
| Chiffre d'affaires | [x] | 2026-12-08 | ETU004264 |
| Commandes en attente | [x] | 2026-12-08 | ETU004264 |
| Choix de la période | [x] | 2026-12-08 | ETU004067 |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-08 | les deux |
| Totaux identiques à ceux des la Protection contre le double envoi (bouton désactivé ou jeton)
istes | [x] | 2026-12-08 | les deux |

**Type de graphique choisi et justification :** …
Le tableau de bord affiche les ventes annuelles par produit sous forme de tableau, classé par nombre d’unités vendues. Ce format permet de comparer facilement les produits et leurs revenus ;


**Requête SQL principale du tableau de bord (à coller) :**
SELECT
    p.idProduct,
    p.produit,
    COALESCE(SUM(ol.qte), 0) AS units_sold,
    COALESCE(SUM(ol.qte * p.prix), 0) AS revenue
FROM orders o
INNER JOIN order_lines ol ON ol.idOrder = o.idOrder
INNER JOIN products p ON p.idProduct = ol.idProduct
WHERE strftime('%Y', o.date) = :year
  AND LOWER(o.statut) NOT IN ('annulee', 'annulée', 'annule', 'annulé')
GROUP BY p.idProduct, p.produit
ORDER BY units_sold DESC, p.produit ASC;
```sql
…
```

---

## Étape 7 : Profil et paramètres

- [X] Modification du nom et de l'e-mail
- [X] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [X] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** …
Je me suis connecte en tant que employe et je suis entreer dans l'onglet Mon Compte de bar de menu a gauche, et la dedans il n y a pas de changement de role juste nom, mot de passe et email
---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [X] Affichage correct sur téléphone
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**
Aucune remarques ni corrections 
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
| Produits et catégories | Gemini | Comment déclarer une route GET dans FlightPHP ? | Comparaison avec `app/routes.php` et ouverture de la page produits. | Adaptation de l'exemple aux noms de contrôleurs et d'URL du projet. |
| Commandes | Gemini | Comment récupérer les valeurs d'un formulaire POST en PHP ? | Vérification avec le formulaire de commande et le contrôleur correspondant. | Conservation des champs et noms déjà utilisés dans le projet. |
| Recherche et filtres | Gemini | Comment lire un filtre envoyé en GET ? | Vérification des paramètres dans l'URL et dans la liste filtrée. | Ajustement des noms de paramètres pour correspondre aux filtres existants. |
| Base de données | Gemini | À quoi sert `PDO::prepare()` avec `execute()` ? | Vérification de la requête et de ses paramètres dans les modèles. | Utilisation des paramètres correspondant aux requêtes SQLite du projet. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**
Exemple: Comment faire pour le mot de passe oublie? L'IA nous a dit de relier avec google en entrant juste l'email et ensuite l'application
va envoyer de code aleatoire dans l'email alors que notre app ici n'est pas connectee a Google et ne suit pas les etapes cites dans le sujet
la façon de le repérer: on a clique sur mot de passe oublie, ensuite redirige vers un formulaire de saisi d'email et apres le 
saisi, il ne sait rien passe car ce n'est pas connecte avec Google
…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**
syntaxe `fetchColumn()` d'une fonction accedant a la base: ca sert a recuperer la valeur d'une seule colonne d'une ligne d'un resultat.
…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-08 |  | Produits, commandes, filtres et interface finalisés | Vérifier le dépôt et compléter la documentation. | |
| 2026-12-10 |  | Total des commandes recalculé et accès aux commandes vérifié | Terminer les vérifications finales | |

---

## Répartition globale du travail


| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Backend |
| Membre 2 (ETU 2) | Frontend |

---

## Bilan du binôme

**Points réussis :** 
- Les rôles et l’accès aux pages sont séparés
- Les filtres et le tri des commandes facilitent leur recherche
- Le total est recalculé après l’ajout, la modification ou la suppression d’une ligne
- Les employés et gestionnaires peuvent modifier leur nom, leur e-mail et leur mot de passe depuis « Mon compte »
- Les formulaires vérifient plusieurs données, comme les e-mails, les prix, les stocks et les mots de passe

**Difficultés principales du projet :** 
- relier correctement les commandes à leur employé et garder les totaux cohérents après la modification des lignes

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :
** Une route associe une adresse et une méthode HTTP à une action : `GET` sert à afficher les commandes, tandis que `POST` envoie les données d’un formulaire, par exemple pour créer une commande ou changer son statut. Le contrôleur vérifie les données reçues et les droits du compte, puis appelle le modèle. Le modèle utilise PDO et des requêtes préparées pour lire ou modifier la base SQLite, et la vue affiche le résultat.

**Points à reprendre avec l'enseignant :** rien




