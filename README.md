# KalyFlow — Gestion de Gargote (Flight PHP)

Application web de gestion de gargote (salle, cuisine, carte des plats, tables, clients, commandes et pilotage) construite avec **Flight PHP v2**, architecture MVC légère, base SQLite locale et thème clair en nuances de blancs.

## Rôles & Permissions

| Rôle | Accès principal |
| :--- | :--- |
| **Visiteur** | Lecture publique de l'accueil (`/`), de la carte (`/menu`) et du plan des tables (`/tables`). Toute action protégée (ex. commander un plat) mémorise son intention via `IntendedActionService`, redirige vers `/login`, puis reprend l'action après connexion. |
| **Utilisateur** | Tableau de bord, prise et suivi des commandes (`/orders`), gestion des fiches clients (`/customers`), profil personnel (`/profile`). |
| **Gestionnaire** | Tous les droits Utilisateur + gestion des plats (`/catalog/*`), catégories (`/categories`), tables (`/tables/*`), suppression logique des commandes et clients. |
| **Administrateur** | Tous les droits + gestion des comptes et rôles (`/admin/users`), corbeille / restauration / suppression définitive (`/admin/trash`), journal d'audit (`/admin/audit`). |

## Installation rapide

1. Installer les dépendances PHP :
   ```bash
   composer install
   ```
2. Importer le schéma et les données de démonstration :
   ```bash
   sqlite3 database/data.sqlite < schema.sql
   sqlite3 database/data.sqlite < seed.sql
   ```
3. Configurer la connexion base de données dans `app/config/config.php` (copié depuis `app/config/config_sample.php`).
4. Lancer le serveur local sur le dossier `public/` :
   ```bash
   php -S localhost:8000 -t public
   ```

## Comptes de démonstration (mot de passe : `password123`)

- **Administrateur** : `admin@kalyflow.mg`
- **Gestionnaire** : `gestion@kalyflow.mg`
- **Utilisateur (Serveur)** : `serveur@kalyflow.mg`

## Fonctionnalités de sécurité niveau 3

- Réinitialisation du mot de passe avec jeton aléatoire de 32 octets, expiration d'une heure, stockage haché avec SHA-256 et limite de cinq demandes par 15 minutes.
- Vérification de l'adresse e-mail après inscription, renvoi du lien en mode démo et confirmation obligatoire avant de remplacer une adresse existante.
- Journal des actions sensibles, connexion échouée, changement de rôle, suppression logique/définitive et opérations sur les comptes.
- Journal paginé avec recherche par action/utilisateur, filtre par entité et filtre par date pour les administrateurs.
- Historique chronologique de chaque changement de statut de commande.
- Contrôle côté serveur des transitions de statut : `EN_COURS -> SERVIE`, puis encaissement ou annulation réservés aux gestionnaires et administrateurs.

## Mode de vérification des e-mails

En environnement local sans serveur SMTP, les liens sont simulés. L'application les place dans la session et les affiche dans les pages de profil ou de mot de passe oublié. Pour un déploiement réel, remplacer cette génération simulée par un service SMTP ou une API d'e-mail sans modifier les routes de validation.

## Fonctionnalités confort et robustesse niveau 3 — partie 2

- Corbeille administrateur pour les plats, clients et commandes : restauration, suppression définitive réservée à l'administrateur et journalisation.
- Restauration indépendante des éléments ; les commandes ou produits liés ne sont pas restaurés automatiquement.
- Alertes calculées côté SQLite : stock inférieur ou égal à 5 portions, commandes actives depuis plus de 45 minutes.
- Préférences personnelles persistantes : langue française ou malgache et activation des notifications.
- Détection hors ligne dans l'interface, conservation des champs saisis et bouton Réessayer.
- Jeton de soumission côté session pour empêcher la création en double lors d'une répétition de l'envoi d'une commande.

## Limites connues

- La purge automatique de la corbeille n'est pas activée : les éléments restent disponibles jusqu'à une décision explicite de l'administrateur.
- Les alertes sont recalculées lors de l'affichage du tableau de bord.
- Les traductions couvrent l'organisation générale de l'interface ; les libellés métier peuvent encore être présents en français.
