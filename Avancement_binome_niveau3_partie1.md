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
| Jeton de réinitialisation expiré | Refusé avec un message clair | … |
| Jeton de réinitialisation déjà utilisé | Refusé | … |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | … |
| Plusieurs demandes rapprochées | Limite appliquée | … |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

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
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Backend |
| Membre 2 (ETU 2) | Frontend |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
