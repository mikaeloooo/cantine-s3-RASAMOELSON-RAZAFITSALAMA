# Journal de travail : ETU4940

> **Exemple fictif**, rempli pour montrer le niveau attendu. Les noms, les numéros et les hash sont inventés.

- **Nom et prénom** : RASAMOELSON MICKAEL
- **Numéro d'étudiant** : ETU4940
- **Rôle dans le binôme** : B
- **Dépôt** :  https://github.com/mikaeloooo/cantine-s3-RASAMOELSON-RAZAFITSALAMA.git
- **Binôme** : RAZAFITSALAMA FABIEN (ETU5035)

## Journal des tâches

Une ligne par tâche (ou par correction importante).

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | T3 : R3 (délai de préparation) et R4 (disponibilité), fichier `src/Disponibilite.php` | <7 caractères de `git log --oneline`> | N1-15, N1-16, N1-17 (R3) ; N1-18 à N1-24 (R4) | <à compléter : A relit T3, remarque> |
| | | | | |
| | | | | |

## Difficultés rencontrées

- **Problème** : comment vérifier R3 et R4 avant que la route `POST /reserver` de A (T1) soit disponible.
  **Cause** : la route dépend du travail de A.
  **Solution** : j'ai écrit les contrôles dans un fichier à part, `src/Disponibilite.php`, et je les ai testés seuls sur la base de démonstration, puis j'ai fait `git pull` pour les brancher dans la route après T1 et T2.

## Apprentissages

- J'ai compris que les réservations annulées sont exclues de la disponibilité par la condition `statut = 'confirmee'` dans la requête qui additionne les couverts d'un jour.
- J'ai compris qu'on compare la période d'une réservation à un jour avec `date_debut <= jour` et `date_fin >= jour`, et qu'on calcule l'écart entre deux dates sans lire l'horloge du serveur.

