# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Doneli-web |
| ETU 1 (numéro étudiant du membre 1) | 4160 |
| Membre 2 (nom, prénom) | ItokianaZ07 |
| ETU 2 (numéro étudiant du membre 2) | 3900 |
| Contexte choisi (gargote, papeterie, autre) | Gargote |
| Nom du projet | KalyFlow |
| Adresse du dépôt Git | https://github.com/ItokianaIZ07/kalyflow |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Aucun point bloquant identifié dans la partie 1. Nous devons surtout éviter de reprendre les anciennes solutions sans les tester lors du parcours complet avec les nouvelles fonctionnalités.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 17/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 17/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 17/12/2026 |
| 4 | Gestion de la perte de connexion | Terminé | 17/12/2026 |
| 5 | Contrôle qualité final | En cours | … |
| 6 | Jalon final du niveau 3 et démonstration | En cours | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 17/12/2026 | les deux |
| Restauration d'un élément | [x] | 17/12/2026 | les deux |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 17/12/2026 | les deux |
| Restauration et suppression définitive écrites dans le journal | [x] | 17/12/2026 | les deux |
| Règle appliquée aux données liées lors d'une restauration | [x] | 17/12/2026 | les deux |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Nous avons choisi une restauration indépendante. Restaurer un client ne restaure pas toutes ses anciennes commandes, et restaurer un plat ne réactive pas automatiquement ses lignes de commande. Cela évite qu'une restauration touche des données auxquelles nous n'avions pas donné notre accord.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Nous ne vidons pas la corbeille automatiquement. Comme le projet ne fixe pas de durée de conservation, une suppression automatique pourrait faire disparaître définitivement une donnée encore utile. L'administrateur reste donc responsable de la purge.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 17/12/2026 | les deux |
| Alerte de commandes en retard | [x] | 17/12/2026 | les deux |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 17/12/2026 | les deux |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 17/12/2026 | les deux |
| Calcul des alertes réalisé côté base de données | [x] | 17/12/2026 | les deux |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 5 portions ou moins.
- Critère d'une commande en retard : commande active `EN_COURS` ou `SERVIE` créée depuis plus de 45 minutes.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*) FROM products
WHERE is_deleted = 0 AND stock_qty <= 5;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 17/12/2026 | les deux |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 17/12/2026 | les deux |
| Activation et désactivation des notifications | [x] | 17/12/2026 | les deux |
| Préférences enregistrées côté serveur | [x] | 17/12/2026 | les deux |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 17/12/2026 | les deux |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Pour les préférences, nous avons utilisé une table `user_preferences` avec les clés `fr` et `mg`. Le choix est enregistré côté serveur, puis lu après la connexion. Comme il n'est pas seulement conservé dans le navigateur, l'utilisateur retrouve sa langue depuis un autre poste.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 17/12/2026 | les deux |
| Saisie du formulaire conservée après l'échec | [x] | 17/12/2026 | les deux |
| Bouton pour réessayer | [x] | 17/12/2026 | les deux |
| Détection de l'état en ligne ou hors ligne | [x] | 17/12/2026 | les deux |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 17/12/2026 | les deux |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Nous avons coupé temporairement le réseau dans les outils du navigateur, puis soumis une commande. L'application affiche une bannière claire, garde les champs à l'écran et propose « Réessayer ». Le renvoi ne doit être déclenché qu'une fois la connexion revenue.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Une seconde soumission peut créer un doublon si le serveur a reçu la première commande mais que le navigateur n'a pas reçu sa réponse. Pour éviter cela, chaque formulaire contient un jeton unique conservé en session. Après l'enregistrement, ce jeton est associé à la commande déjà créée. Si l'utilisateur renvoie le même jeton, l'application redirige vers cette commande au lieu d'en enregistrer une nouvelle.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** Nous n'avons pas ajouté de vidage automatique de la corbeille, car nous n'avions pas de durée de conservation validée. Les traductions sont limitées à l'organisation principale de l'interface. La reprise hors ligne doit encore être testée sur tous les formulaires et avec plusieurs navigateurs.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** https://github.com/ItokianaIZ07/kalyflow/commit/0612a4f29f54f4ccbe092d389841d20714e49927

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 3 partie 2 | Copilot SDK dans VS Code | Génération du code des préférences, alertes, corbeille, reprise hors ligne et idempotence | Tests PHP, reconstruction SQLite et vérification HTTP | Adaptation aux conventions MVC Flight PHP déjà présentes |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Au début, une traduction complète côté navigateur aurait été plus facile à implémenter, mais elle ne respectait pas l'exigence de retrouver le choix depuis un autre navigateur. Nous avons donc abandonné cette idée au profit d'une préférence enregistrée dans SQLite et relue après connexion.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Nous avons compris qu'un jeton unique permet d'identifier une même demande même si elle est envoyée plusieurs fois. Cela est utile lorsque le serveur reçoit la commande avant que le navigateur ne perde sa réponse.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 17/12/2026 | 1 h 30 | Nous avons ajouté les alertes, les préférences, la reprise hors ligne, la corbeille et complété la fiche | Tester les parcours sur téléphone et ordinateur | La simulation hors ligne doit être refaite avec un navigateur réel |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Partie serveur, base SQLite, contrôleurs et contrôle des droits |
| Membre 2 (ETU 2) | Interface, vérifications dans le navigateur et organisation de la démonstration |

---

## Bilan final du projet

**Points réussis :** Les droits restent vérifiés côté serveur, les éléments supprimés peuvent être retrouvés puis restaurés, les alertes sont calculées depuis SQLite, les préférences sont enregistrées et les soumissions répétées sont contrôlées.

**Difficultés principales du projet :** Il a fallu garder les mêmes règles dans les contrôleurs, les modèles et les vues. La partie la plus délicate a été de représenter une coupure réseau sans perdre ce que l'utilisateur avait déjà saisi.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Nous avons mieux distingué l'accès réservé aux administrateurs des simples actions d'interface. Un formulaire ne doit pas faire confiance au navigateur : les données sont vérifiées par la route, les contrôleurs valident le traitement, puis SQLite confirme ou refuse l'enregistrement.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Au début, nous demandions surtout du code prêt à utiliser. Nous vérifions maintenant chaque proposition, la lisons ensemble, lançons les tests et modifions ce qui ne correspond pas au projet. Nous devons pouvoir expliquer chaque fonctionnalité par nous-mêmes.

**Points à reprendre avec l'enseignant :** Nous aimerions savoir quelle durée de conservation proposer pour vider automatiquement la corbeille. Nous souhaitons aussi préciser jusqu'où les libellés métier doivent être traduits.
