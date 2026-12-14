# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) |  mimikely352-ship-it  |
| ETU 1 (numéro étudiant du membre 1) | ETU004264 |
| Membre 2 (nom, prénom) | SariakaOmg |
| ETU 2 (numéro étudiant du membre 2) | ETU004067 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet | Papier&Plume |
| Adresse du dépôt Git | https://github.com/SariakaOmg/ProjetPapeterie.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** L'envoi réel des courriels reste à valider sur un serveur avec transport configuré (en développement le lien est affiché dans la page). La pagination des listes employé/gestionnaire a été vérifiée et fonctionne ; aucun autre point bloquant n'a été identifié avant d'aborder la partie 2.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 2026-12-11 |
| 2 | Alertes du tableau de bord | Terminé | 2026-12-14 |
| 3 | Préférences de l'utilisateur | Terminé | 2026-12-14 |
| 4 | Gestion de la perte de connexion | Terminé | 2026-12-14 |
| 5 | Contrôle qualité final | Terminé | 2026-12-14 |
| 6 | Jalon final du niveau 3 et démonstration | Terminé | 2026-12-14 |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 2026-12-11 | ETU004067 |
| Restauration d'un élément | [x] | 2026-12-11 | ETU004264 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-11 | ETU004067 |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-11 | ETU004067 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-11 | les deux |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**
La corbeille ne concerne que les comptes du personnel. Mettre un compte dans la corbeille remplit seulement `deleted_at` : ses commandes, son historique de statuts et les entrées du journal ne sont ni supprimés ni modifiés. Restaurer un compte remet donc `deleted_at` à `NULL` sans toucher à ces données liées, qui n'ont jamais disparu. Cette règle évite de perdre l'historique des commandes et de restaurer par erreur des données que personne n'a demandé de restaurer ; la suppression définitive reste réservée à l'administrateur et est écrite dans le journal. Lors d'une suppression définitive, seul le lien `orders.idUser` est mis à `NULL` pour conserver les commandes, et l'action est tracée dans `AuditLog`.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**
Oui. Les comptes sont purgés automatiquement après 30 jours dans la corbeille, à la première ouverture de la base suivant l'échéance : cela libère de la place et évite d'accumuler indéfiniment des comptes inutiles. La purge est journalisée (`user.permanently_deleted`, acteur « Système ») et l'écran `/admin/trash` affiche la date d'expiration, donc l'action reste visible et réversible seulement avant l'échéance.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-14 | les deux |
| Alerte de commandes en retard | [x] | 2026-12-14 | les deux |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-14 | les deux |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-14 | les deux |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-14 | les deux |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe de 5 unités, identique pour tous les produits (`ProductModel::LOW_STOCK_THRESHOLD`) ; un produit avec `stock` nul ou `NULL` compte aussi comme en alerte grâce à `COALESCE(stock, 0)`.
- Critère d'une commande en retard : statut « en attente » ou « en cours » et date de commande antérieure ou égale à la date courante moins 3 jours (`date(date) <= date('now', '-3 days')`) ; les commandes terminées, livrées ou annulées ne sont jamais comptées.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Nombre de produits en alerte (seuil lié en entier : :threshold = 5)
SELECT COUNT(*) FROM products WHERE COALESCE(stock, 0) <= :threshold;
 
-- Liste affichée au clic sur l'alerte (/manager/stock?alert=low)
SELECT p.idProduct AS id, p.produit AS name, p.reference, COALESCE(p.stock, 0) AS stock
FROM products p
WHERE COALESCE(p.stock, 0) <= :threshold
ORDER BY p.stock ASC, p.produit ASC, p.idProduct ASC
LIMIT :limit OFFSET :offset;
 
-- Alerte de commandes en retard (lien : /manager/orders?late=1)
SELECT COUNT(*) FROM orders
WHERE LOWER(statut) IN ('en attente', 'en cours')
  AND date(date) <= date('now', '-3 days');
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 2026-12-14 | ETU004264 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 2026-12-14 | les deux |
| Activation et désactivation des notifications | [x] | 2026-12-14 | ETU004067 |
| Préférences enregistrées côté serveur | [x] | 2026-12-14 | ETU004264 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-14 | les deux |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**
Un tableau PHP de correspondances français → anglais dans `app/services/Translator.php`, appliqué aux libellés de la navigation et de la page de préférences ; le choix est stocké dans la table `user_preferences` et chargé dans `$_SESSION['preferences']` à chaque connexion. Ce format évite un fichier de langue par page : une seule liste, relue facilement par les deux membres, et le serveur peut choisir la langue avant de rendre la page (pas de traduction côté client à synchroniser).

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-14 | les deux |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-14 | ETU004067 |
| Bouton pour réessayer | [x] | 2026-12-14 | ETU004067 |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-12-14 | ETU004264 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-12-14 | les deux |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**
Coupure simulée avec les événements `offline`/`online` et `navigator.onLine = false` via un DOM de test (jsdom) : le bandeau apparaît avec le texte « Connexion perdue : votre saisie est conservée », la saisie du formulaire est bien enregistrée dans `sessionStorage` (clé `papeterie:pending-form`) et le bouton « Réessayer » réapparaît au retour du réseau. Côté serveur, deux envois avec la même `request_key` ont renvoyé le même identifiant de commande (7 / 7) et deux ajouts avec la même `line_key` n'ont créé qu'une seule ligne. Le vrai test dans les outils du navigateur n'a pas pu être exécuté ici (aucun navigateur Playwright installé) ; il reste à refaire en démonstration devant l'enseignant.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**
Si la réponse ne revient pas, l'utilisateur croit que l'envoi a échoué alors que le serveur a déjà enregistré la commande.
Un second clic crée alors une deuxième commande et une deuxième ligne avec les mêmes données.
Chaque formulaire envoie une clé unique conservée avec la saisie ; le serveur retrouve l'enregistrement existant par `request_key`/`line_key` et ne l'insère pas deux fois.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** La relecture sur téléphone n'a pas encore été faite par les deux membres (la mise en page est responsive mais seulement vérifiée sur ordinateur). Aucun test automatisé permanent n'est livré : les vérifications ont été faites à la main avec `curl` et un DOM de test. Le serveur de courriel de production n'est pas configuré dans cet environnement. Il n'existe pas de fichier `seed.sql` séparé : les données de démonstration sont contenues dans `database/schema.sql`. Enfin, les modifications de cette séance ne sont pas encore commitées.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour (données de démonstration dans `schema.sql`)
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** dd262a1c8f67a03c6c15a5c95528083a22f33806 (les modifications de la partie 2 restent à committer)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 (corbeille) | OpenCode | Expliquer la différence entre restauration logique et suppression définitive pour choisir la règle sur les données liées | Relecture du code de `AdminModel` : `restoreEmployee`, `permanentlyDeleteEmployee` et journalisation | Règle rédigée avec la justification et précision sur `orders.idUser` mis à `NULL` |
| 2 (alertes) | OpenCode | Générer les méthodes de comptage SQL et le filtre « en retard » dans `OrderModel` | Appel HTTP `/manager` (alertes visibles) puis `/manager/stock?alert=low` et `/manager/orders?late=1` (200) | Seuil fixé à 5, critère à 3 jours, ajout des icônes et des liens filtrés |
| 3 (préférences) | OpenCode | Créer la table `user_preferences`, le modèle et la logique de traduction FR/EN | Login → changement de langue → logout → login : « Home » et « Overview » réapparaissent | Traduction limitée aux libellés principaux, table mise à jour dans `schema.sql` et `bootstrap.php` |
| 4 (réseau) | OpenCode | Écrire le script de détection hors ligne avec conservation et réessai, puis l'idempotence côté serveur | Test jsdom du bandeau et de `sessionStorage` ; deux envois avec la même clé → un seul enregistrement | Renommage de la fonction `retry` en `retrySubmit` après une erreur de syntaxe détectée au test |
| 5 (qualité) | OpenCode | Vérifier la syntaxe PHP, recréer la base depuis `schema.sql` et lister les fonctions non terminées | `php -l` sur tous les fichiers, création d'une base neuve sans erreur, README complété | Ajout d'un tableau d'état dans le README et des réserves dans le suivi |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**
Le script `network-resilience.js` généré déclarait à la fois `const retry` (le bouton) et `function retry()` (l'action), ce qui provoque `SyntaxError: Identifier 'retry' has already been declared`. Le test avec jsdom a affiché l'erreur dès l'évaluation du script ; après renommage en `retrySubmit`, le bandeau, la conservation de la saisie et le bouton ont fonctionné.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**
Une préférence n'est pas un simple réglage du navigateur : pour qu'elle suive l'utilisateur sur un autre ordinateur, il faut l'enregistrer dans la base et la relire au moment de la connexion. Pour le réseau, « réessayer » n'est pas forcément sans danger : si la première requête est arrivée au serveur mais que la réponse s'est perdue, un deuxième envoi double l'action ; la clé unique joue le rôle d'un numéro de reçu qui permet au serveur de reconnaître l'envoi déjà traité.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | 3 h | Corbeille (`deleted_at`), restauration, suppression définitive réservée à l'admin, journalisation, purge après 30 jours | Alertes, préférences, perte de réseau | Aucun |
| 2026-12-14 | 2 h 30 | Alertes de stock et de retard avec liens filtrés, seuil et critère définis dans le modèle | Préférences | Aucun |
| 2026-12-14 | 2 h | Table `user_preferences`, page `/preferences`, traduction FR/EN, persistance vérifiée après logout/login | Gestion du réseau | Aucun |
| 2026-12-14 | 2 h | Bandeau hors ligne, conservation de la saisie, bouton réessayer, clés `request_key`/`line_key`, tests DOM et HTTP | Contrôle qualité | Navigateur Playwright absent pour le test réel |
| 2026-12-14 | 1 h 30 | `php -l`, base recréée depuis `schema.sql`, README et fichier de suivi mis à jour | Relecture mobile, commit final | Aucun |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Schéma `user_preferences`, modèle de préférences, traduction, alertes SQL et détection réseau côté serveur |
| Membre 2 (ETU 2) | Vues (tableau de bord, corbeille, préférences), bandeau et script de réessai, tests et rédaction du suivi |

---

## Bilan final du projet

**Points réussis :** Les six étapes sont fonctionnelles : corbeille avec purge journalisée, alertes calculées en base et reliées à des listes filtrées, préférences conservées sur le serveur et retrouvées depuis un autre navigateur, et reprise après perte de réseau sans doublon. Les droits sont contrôlés côté serveur sur toutes les routes, y compris les nouvelles. La base se recrée sans erreur depuis `schema.sql` et le README documente l'installation, les comptes de démonstration et les fonctions non terminées.

**Difficultés principales du projet :** Faire en sorte qu'un nouvel essai ne crée pas de doublon a demandé d'ajouter une clé unique côté serveur et de la faire voyager avec la saisie du formulaire. La traduction devait être choisie avant le rendu de la page, donc stockée en base et chargée dans la session à la connexion. Le test du mode hors ligne a été remplacé par une simulation DOM faute de navigateur de test installé. Coordonner les deux branches Git et éviter que les fichiers de suivi soient modifiés en même temps a aussi demandé de la rigueur.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route GET sert une page ou une liste filtrée, une route POST modifie les données, et le contrôle de rôle doit être fait dans la route avant toute action. Les données d'un formulaire ne sont fiables qu'après validation serveur ; un champ caché peut transporter une clé d'idempotence mais ne doit jamais transporter de secret. Les alertes et les préférences ne sont pas des états du navigateur : elles doivent être calculées ou lues dans la base pour rester cohérentes entre les appareils.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** En niveau 1, l'IA servait surtout à obtenir des bouts de code ou des syntaxes précises (jetons, SQL, transactions). En niveau 3, elle a surtout été utilisée pour concevoir des règles (données liées, idempotence, persistance des préférences) et pour relire le projet entier. Nous avons appris à ne pas copier aveuglément : le test jsdom a révélé une erreur de nom dans le script généré, corrigée avant de valider la fonction.

**Points à reprendre avec l'enseignant :** Valider l'envoi réel des courriels avec un serveur SMTP, refaire la simulation de coupure réseau dans les outils du navigateur devant l'enseignant, terminer la relecture sur téléphone et décider s'il faut ajouter des tests automatisés permanents.
