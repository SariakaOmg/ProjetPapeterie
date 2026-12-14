# Papier & Plume — gestion de papeterie

Application web PHP construite avec FlightPHP selon une architecture MVC. Elle permet de consulter le catalogue d’une papeterie et de gérer les produits, le stock, les promotions, les collections, les commandes et les comptes du personnel selon le rôle connecté.

## Démarrer le projet

Prérequis : PHP avec les extensions PDO et PDO SQLite, Composer, et une base SQLite.

Depuis `flight-mvc-validation-skeleton/` :

```bash
composer install
php -S localhost:8080 -t public
```

Ouvrir ensuite <http://localhost:8080>. La configuration ouvre `database/papeterie.sqlite`. Le schéma et les données de démonstration sont décrits dans `database/schema.sql`. Les photos du catalogue sont dans `assets/products/` et sont publiées depuis `public/assets/products/`.

En mode développement (`APP_ENV` absent ou différent de `production`), la récupération du mot de passe affiche le lien de réinitialisation dans l’application, sans e-mail. En production (`APP_ENV=production`), elle l’envoie avec `mail()`. Le lien reste valable une heure ; configurez alors le transport de courriels PHP et `APP_BASE_URL`. `MAIL_FROM` peut définir l’adresse expéditrice. Ne laissez pas le mode développement activé sur un site public.

## Fonctionnement par rôle

### Visiteur

Le catalogue public est consultable sans connexion. L’accueil affiche les promotions, les meilleures ventes et les nouveautés. Le visiteur peut parcourir les catégories et collections, rechercher et trier les produits, consulter leur fiche et voir les informations de stock et de prix. Il n’y a pas de fonctionnalité de panier ni de commande en ligne.

### Employé

L’employé consulte uniquement les commandes qu’il a créées. Il peut en modifier le statut et les lignes (ajout, quantité, suppression) ; le total est recalculé depuis les lignes et remises.

Les employés et gestionnaires peuvent ouvrir « Mon compte » depuis leur navigation pour modifier leur nom et leur adresse e-mail, ou changer leur mot de passe en confirmant l’ancien.

### Gestionnaire

Le gestionnaire consulte le tableau de bord des ventes par année, gère le stock et les produits, crée des collections et des promotions, puis associe une promotion existante ou une collection à un produit. Il peut aussi augmenter le stock en rayon.

Le tableau de bord affiche deux alertes calculées dans la base : les produits dont le stock est ≤ 5 (lien vers `/manager/stock?alert=low`) et les commandes « en attente » ou « en cours » datant de plus de 3 jours (lien vers `/manager/orders?late=1`). Chaque alerte est annoncée par un mot et une icône, jamais par la couleur seule.

### Administrateur

L’administrateur consulte le tableau de bord, crée des comptes employés ou gestionnaires et déplace les comptes supprimés dans la corbeille. Il peut les restaurer ou les supprimer définitivement. Les comptes de la corbeille sont purgés automatiquement après 30 jours, à la première connexion à la base suivant leur échéance. La suppression du dernier membre actif d’un rôle est bloquée.

### Préférences et robustesse (tous les comptes du personnel)

La page `/preferences` enregistre sur le serveur (table `user_preferences`) la langue des libellés principaux (français ou anglais) et l’activation des notifications d’alertes. Ces choix sont rechargés à chaque connexion, donc conservés après déconnexion et changement de navigateur.

En cas de perte de réseau, un bandeau indique que la saisie est conservée et propose un bouton « Réessayer ». Les formulaires de création utilisent une clé unique (`request_key` pour les commandes, `line_key` pour les lignes) : un nouvel essai avec la même clé ne crée aucun doublon.

Les routes de gestion et d’administration vérifient le rôle côté serveur. Une navigation vers la boutique peut afficher le menu visiteur sans fermer la session du personnel.

## Fonctions non terminées ou partielles

| Fonction | État | Détail |
|---|---|---|
| Envoi réel des courriels en production | À vérifier | Nécessite un serveur SMTP configuré ; en développement le lien est affiché dans la page |
| Tests automatisés des parcours critiques | Non réalisés | Les parcours ont été vérifiés manuellement (HTTP et navigateur) |
| Parcours sur téléphone | Partiel | Mise en page responsive vérifiée sur ordinateur ; relecture mobile à terminer |
| Facturation / génération de PDF | Non prévue | hors périmètre du niveau 3 |
| Panier et commande en ligne par le visiteur | Non prévue | les commandes sont créées par le personnel |


### Comptes de demonstration
|Role   |Email | Mot de passe|
|-------|------|-------------|
|Admin  | admin@papeterie.local| password|
|Gestionnaire | gestionnaire@papeterie.local| password|
|User  | employe@papeterie.local| password|
|User  | employe@gmail.com      | password1|
|Gestionnaire|gestion@gmail.com|password|


## Organisation du code

- `app/routes.php` déclare les routes HTTP et applique les règles d’accès.
- `app/controllers/` traite les actions des pages et formulaires.
- `app/models/` contient les accès aux données SQLite.
- `app/views/` contient les vues publiques, employé, gestionnaire et admin.
- `app/middleware/RoleGuard.php` protège les pages réservées aux rôles.
- `database/schema.sql` décrit les tables et les données initiales.
- `public/index.php` est le point d’entrée web.

Les formulaires en écriture utilisent des routes POST ; les listes et fiches utilisent des routes GET. Les mots de passe du personnel sont enregistrés sous forme hachée.
