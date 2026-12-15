# KalyFlow — Gestion de Gargote (Flight PHP)

Application web de gestion de gargote (salle, cuisine, carte des plats, tables, clients, commandes et pilotage) construite avec **Flight PHP v2**, architecture MVC légère, base MySQL/MariaDB et thème clair en nuances de blancs.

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
   mysql -u root -p < database/schema.sql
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
