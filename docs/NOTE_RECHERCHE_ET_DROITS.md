# KalyFlow — Matrice des droits & Note de recherche (Phase 0)

## 1. Matrice des droits par rôle

| Fonctionnalité / Route | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| :--- | :---: | :---: | :---: | :---: |
| Accueil, Carte (`/menu`), Plan tables (`/tables`) | Lecture | Lecture | Lecture | Lecture |
| Action « Commander » (`/intent/order`) | Redirection `/login` + reprise | Oui | Oui | Oui |
| Tableau de bord (`/dashboard`) | Non | Oui | Oui | Oui |
| Commandes (`/orders`, `/orders/create`, statut) | Non | Oui | Oui | Oui |
| Suppression logique commande / client | Non | Non | Oui | Oui |
| Clients (`/customers`, création, édition, fiche) | Non | Oui | Oui | Oui |
| Plats, Catégories, Tables (CRUD) | Non | Non | Oui | Oui |
| Profil & changement mot de passe (`/profile`) | Non | Oui | Oui | Oui |
| Utilisateurs, Corbeille, Journal d'audit (`/admin/*`) | Non | Non | Non | Oui |

## 2. Note de recherche documentée

- **Authentification, hachage & session vs jeton :** `password_hash()` avec Bcrypt (`PASSWORD_DEFAULT`, coût ≥ 10-12) protège les empreintes contre le cassage par force brute (OWASP Password Storage Cheat Sheet). Une session serveur (`$_SESSION` + `session_regenerate_id(true)`) associée à des cookies `HttpOnly` convient aux applications web monolithiques SSR comme Flight PHP, évitant l'exposition d'un JWT dans `localStorage`.
- **Autorisation & routes 404 :** Le contrôle d'accès est appliqué côté serveur avant chaque contrôleur via `AuthGuard::requireAuth()`, `requireManagerOrAdmin()` et `requireAdmin()`, complété par le masquage adaptatif des menus. Toute route inexistante ou identifiant introuvable renvoie proprement un code HTTP `404` avec vue dédiée (`errors/404.php`).
- **Pagination, tri, filtres côté serveur & prévention N+1 :** Les listes (`/menu`, `/orders`, `/customers`, `/admin/audit`) exécutent `LIMIT/OFFSET`, `ORDER BY` par liste blanche et requêtes préparées `PDO` côté serveur pour limiter la charge mémoire. Les relations (tables, clients, catégories, lignes de commande) sont chargées par `JOIN` ou requête groupée unique, éliminant les requêtes `N+1`.
- **Validation, anti-double envoi & suppression logique :** Chaque formulaire valide les champs côté serveur et verrouille le bouton d'envoi côté client (`app.js`) pour empêcher les doubles soumissions. Les suppressions courantes marquent `deleted_at` / `is_deleted` (préservant l'historique comptable), tandis que la purge définitive reste réservée à l'administrateur dans `/admin/trash`.
- **KPIs gargote, sécurité profil & accessibilité :** Le tableau de bord suit les commandes du jour, le chiffre d'affaires encaissé, l'occupation des tables et le top des plats. La mise à jour du profil exige le mot de passe actuel (`verifyCurrentPassword`), les erreurs masquent toute trace technique, et le thème en nuances de blancs respecte un contraste WCAG ≥ 4.5:1 (`#1c1917` sur `#ffffff` / `#faf9f6`, ratio > 16:1).
