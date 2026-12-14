# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | mimikely352-ship-it |
| ETU 1 (numéro étudiant du membre 1) | ETU004264 |
| Membre 2 (user git) | SariakaOmg  |
| ETU 2 (numéro étudiant du membre 2) | ETU004067 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet | Papier&Plume |
| Adresse du dépôt Git |  https://github.com/SariakaOmg/ProjetPapeterie.git  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …
    - Le profil des user, gestionnaire, admin
    - la pagination sur les listes
---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | termine | 2026-12-11 |
| 2 | Vérification de l'adresse e-mail | termine | 2026-12-10 |
| 3 | Journal des actions sensibles |termine | 2026-12-09 |
| 4 | Historique des changements de statut des commandes | terminé | 2026-12-11 |
| 5 | Tests de sécurité de la partie 1 | termine | 2026-12-10 |
| 6 | Jalon de la partie 1 | termine | 2026-12-10 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-11 | ETU004264 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-11 | ETU004264 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-11 | ET004067 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-11 | ETU004264 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-11 | ETU004067 |
| Message identique que le compte existe ou non | [x] | 2026-12-11 | ETU004067 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-11 | ETU004264 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : une heure pour laisser le temps d'ouvrir le courriel tout en limitant la période où un lien intercepté pourrait être utilisé
- Jeton stocké en clair ou haché, avec la raison : haché dans la base , seul le jeton brut transmis par courriel permet de retrouver la demande
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi reel avec la fonction PHP `mail()`. Le serveur doit etre configure pour acheminer les courriels (`APP_BASE_URL` et transport de courrier) ; l'envoi effectif reste a verifier dans cet environnement.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton expire après une heure pour réduire le risque qu'un ancien lien soit réutilisé.
Il est à usage unique : après le changement du mot de passe, la demande correspondante est supprimée.
La base ne conserve que son empreinte SHA-256, et l'adresse est limitée à trois demandes par heure.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-11 | ETU004264 |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-11 | ETU004264 |
| Renvoi possible du lien | [x] | 2026-12-11 | ETU004067 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-11 | ETU004067 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-11 | ETU004264 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-11 | les deux |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**
la connexion et l’accès aux pages réservées sont bloqués tant que l’adresse e-mail n’est pas confirmée. L’utilisateur peut demander un nouveau lien de vérification. Cette règle empêche l’utilisation d’une adresse qui ne lui appartient pas
…

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-11 | les deux |
| Connexions échouées enregistrées | [x] | 2026-12-11 | ETU004264 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-11 | ETU004264 |
| Changements de rôle enregistrés | [x] | 2026-12-11 | ETU004067 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | les deux |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-11 | ETU004067 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-11 | ETU004067 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Echec de Connexion | Reperer les tentatives d’acces incorrectes et surveiller les acces non autorises |
| Connexion refusee, adresse non verifiee | Garder une trace des connexions bloquees avant confirmation de l’adresse |
| Compte place dans la corbeille| Savoir qui a supprime un compte et quand |
| Compte supprime definitivement | Garder une trace des suppressions irreversibles, y compris automatiques.|
| Compte restaure | Suivre les restaurations effectuees depuis la corbeille|
| Rôle attribue ou modifie | Suivre les changements de droits et savoir qui les a effectues |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-11 | ETU004067 |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-11 | ETU004264 |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-11 | ETU004264 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-11 | ETU004067 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| En attente | En cours ; Annulée | Employé pour « En cours » ; Gestionnaire pour l’annulation |
| En cours | Terminée ; Annulée | Employé pour « Terminée » ; Gestionnaire pour l’annulation |
| Terminée | Livrée ; Annulée | Employé pour « Livrée » ; Gestionnaire pour l’annulation |
| Livrée | Aucune (statut final) | Aucun |
| Annulée | Aucune (statut final) | Aucun |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Conforme. Jeton forcé à « il y a 1 minute » : la page affiche « Ce lien est invalide ou expiré. Demandez-en un nouveau. » ; l'envoi du formulaire est refusé avec le même message et le mot de passe n'est pas modifié (l'ancien fonctionne toujours) |
| Jeton de réinitialisation déjà utilisé | Refusé | Conforme. Après un premier changement (redirection vers `/login?password_reset=1`), le même lien est refusé en consultation et en envoi (« invalide ou expiré ») ; le nouveau mot de passe permet de se connecter, l'ancien non |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Conforme. Message strictement identique pour `inconnu@exemple.com` et pour un compte existant (comparaison des deux textes) ; aucun lien généré pour l'adresse inconnue. En mode développement, le lien est affiché seulement pour un compte existant (comportement prévu hors production) |
| Plusieurs demandes rapprochées | Limite appliquée | Conforme. 6 demandes d'affilée pour la même adresse : un lien est créé pour les demandes 1 à 3, aucun pour les demandes 4 à 6 (compteur à 6 dans `password_reset_limits`) |
| Accès au journal avec un compte non administrateur | Refus (403) | Conforme. Employé : 403 ; gestionnaire : 403 ; visiteur non connecté : redirection vers `/login` ; administrateur : 200 |
| Changement de statut non autorisé par un utilisateur | Refus | Conforme. Employé, commande « en cours » : vers « livrée » (saut) 403, vers « en attente » (retour) 403, vers « annulée » 400, statut inventé 400 ; depuis « livrée » (statut final) 403 ; commande d'un autre employé 404 ; gestionnaire 403 ; visiteur redirigé vers `/login`. Les transitions autorisées (« terminée » puis « livrée ») répondent 303 et ajoutent 2 lignes à `order_status_history` |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 (mot de passe oublié) | Claude | Syntaxe SQL « upsert » : `INSERT … ON CONFLICT(email_hash) DO UPDATE SET request_count = CASE WHEN … THEN 1 ELSE request_count + 1 END` pour compter les demandes par heure | 6 demandes d'affilée pour la même adresse : un lien n'est créé que pour les 3 premières | Noms de table et de colonnes adaptés au projet, fenêtre fixée à 1 heure, seuil `<= 3` |
| 1 (mot de passe oublié) | Claude | Syntaxe PHP du jeton : `bin2hex(random_bytes(32))`, `hash('sha256', $token)` et `preg_match('/^[a-f0-9]{64}$/', $token)` | Seul un jeton de 64 caractères hexadécimaux est accepté ; la base ne contient que l'empreinte | Le jeton brut n'est plus jamais stocké, seulement son hash |
| 1 (mot de passe oublié) | Claude | Syntaxe de date SQLite : `datetime("now", "+1 hour")` et `expires_at > datetime("now")` | Jeton forcé à « il y a 1 minute » dans la base : lien refusé | Durée de validité choisie : 1 heure |
| 4 (historique des statuts) | Claude | Syntaxe PHP/PDO d'une transaction (`beginTransaction()`, `commit()`, `rollBack()`) et `in_array($valeur, $liste, true)` en comparaison stricte | Règle `canTransition` testée sur 6 cas (autorisés et refusés) | Transitions limitées au tableau défini à l'étape 4 |
 

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-10 | 2 h | Table `AuditLog`, enregistrement des connexions échouées et des suppressions, ajustements d'interface (couleur des boutons), mise à jour du README | Écran `/admin/journal` avec filtres, vérification de l'e-mail | Aucun |
| 2026-12-10 | 3 h | Vérification de l'adresse e-mail (jeton, renvoi, accès limité), changement d'adresse, journal paginé avec filtres, première version du fichier de suivi | Mot de passe oublié, historique des statuts, tests | Envoi réel des e-mails impossible à confirmer en local |
| 2026-12-11 | 1 h 30 | Mot de passe oublié (jeton expirant, usage unique, limite), historique des changements de statut, tests de sécurité, jalon de la partie 1 | Corriger la pagination des listes | Envoi réel avec `mail()` à vérifier sur un vrai serveur ; le mode développement affiche le lien à la place |
 
---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Backend |
| Membre 2 (ETU 2) | Frontend |

---

## Bilan de la partie 1

**Points réussis :** Le mot de passe oublié respecte les bonnes pratiques : jeton aléatoire haché, expirant au bout d'une heure, à usage unique, avec un message identique que le compte existe ou non et une limite de 3 demandes par heure. La vérification de l'e-mail bloque l'accès tant que l'adresse n'est pas confirmée. Le journal garde une trace des actions sensibles sans jamais écrire de mot de passe ni de jeton. Les six tests de sécurité de l'étape 5 ont tous donné le résultat attendu.
 
**Difficultés principales :** Gérer les statuts de commande avec leurs variantes d'écriture (« terminée » ou « terminee », « validée » ramenée à « en cours ») pour que les transitions restent contrôlées côté serveur. Tester l'envoi des e-mails sans serveur de courrier : nous avons dû prévoir un mode développement qui affiche le lien dans la page. Coordonner nos deux branches Git et les fusions pendant que les fichiers de suivi changeaient en même temps.
 
**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Cacher un bouton ne protège rien : c'est le serveur qui doit refuser l'action (erreur 403), car n'importe qui peut taper l'adresse à la main. De même, un jeton de réinitialisation est comme une clé temporaire : il doit expirer, ne servir qu'une fois et n'être stocké que sous forme d'empreinte, pour qu'une fuite de la base ne donne accès à aucun compte. Enfin, répondre exactement la même chose que l'adresse existe ou non évite qu'on devine qui a un compte.
 
**Points à reprendre avec l'enseignant :** …
