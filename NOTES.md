# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | <nom et prénom de A> | ETU<numéro de A> | <identifiant GitHub de A> |
| Étudiant B | <ton nom et prénom> | ETU<ton numéro> | mikaeloooo |

Adresse du dépôt public : https://github.com/mikaeloooo/cantine-s3-RASAMOELSON-RAZAFITSALAMA

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

- **Où se trouve chaque règle** :
  - R1 et R2 (validation des saisies et des dates) et la route `POST /reserver` : `public/index.php` (travail de A).
  - R3 et R4 : `src/Disponibilite.php` (travail de B). Un fichier séparé par tâche limite les conflits Git.
  - R5, R6 et R7 (calcul du montant) : `src/Prix.php` (travail de B), dans une fonction à part appelée par la route.
  - R8 (annulation avec remboursement) : route `POST /annuler/@id` (travail de A).
- **Ordre des contrôles** : R1, R2, R3, R4, avec l'opérateur `??` pour que le premier refus s'affiche seul. Un refus n'enregistre rien.
- **Argent en entiers** : tout est en Ariary, avec `intdiv` pour les divisions et une formule d'arrondi sans `round()`.
- **Date du jour** : toujours reçue du formulaire (`date_jour`), jamais lue depuis l'horloge du serveur.
- **Requêtes préparées** partout (`prepare` et `execute`), aucune variable collée dans le SQL.
- **Difficultés** : <à compléter avec tes vraies difficultés : par exemple le push refusé (`fetch first`) réglé par `git pull`, ou l'erreur 500 réglée avec `php bin/init-db.php`>.

---

## Réponses aux questions de réflexion

### Niveau 1

1. **Pourquoi ne pas compter seulement sur les contrôles du navigateur ?**
   Les contrôles du navigateur (champ « nombre », champ « date ») s'exécutent chez le client : on peut les contourner en désactivant JavaScript, en modifiant la page, ou en envoyant directement une requête HTTP (avec `curl` par exemple). Le serveur reçoit alors n'importe quelle valeur (« abc », « 10/04/2026 »). Seul le contrôle en PHP, côté serveur, garantit qu'aucune mauvaise réservation n'est enregistrée dans la base. Les champs sont d'ailleurs en texte libre dans ce TP pour que ces valeurs fausses puissent être essayées.

2. **Où les réservations annulées sont-elles exclues, et que verrait Mme Hanta si on l'oubliait ?**
   Cette règle est appliquée dans `Disponibilite::couvertsReserves()` (fichier `src/Disponibilite.php`), par la condition `statut = 'confirmee'` dans la requête qui additionne les couverts d'un jour. Si on l'oubliait, les places d'une réservation annulée resteraient comptées comme occupées. Par exemple, le 2026-03-10, l'annulée n° 4 (50 couverts) s'ajouterait aux 80 couverts du Collège : la demande de 40 couverts du cas N1-22, qui doit être acceptée (80 + 40 = 120), serait refusée à tort. Mme Hanta verrait des refus « R4 : plus assez de places » alors que la cuisine a des places libres.

3. **Pourquoi vérifier les règles dans un ordre fixe ?**
   Un ordre fixe rend le résultat prévisible : le premier refus s'affiche seul, et les mêmes saisies donnent toujours le même message. Il est aussi nécessaire techniquement : R3 et R4 utilisent des dates et des nombres, qui ne sont fiables que si R1 et R2 ont déjà validé le format. Exemple de saisie qui viole deux règles : couverts « abc » avec un début le 2026-03-02. Elle viole R1 (couverts non numériques) et R3 (début le jour même). Seul « R1 : ... » s'affiche, car R1 est contrôlée en premier.

### Niveau 2

1. **Pourquoi garder l'argent en entiers (Ariary) plutôt qu'en nombres à virgule ?**
   Les nombres à virgule (flottants) sont stockés en binaire et la plupart des décimaux n'ont pas de représentation exacte. En PHP, `0.1 + 0.2 == 0.3` donne `false`, car `0.1 + 0.2` vaut `0.30000000000000004`. Avec de l'argent, ces petits écarts produiraient des montants faux d'un Ariary ou des comparaisons ratées. Avec des entiers et `intdiv`, les calculs sont exacts. En plus, l'Ariary n'a pas de petite monnaie dans ce TP, et l'arrondi à la centaine se fait avec des entiers : `intdiv($montant + 99, 100) * 100`.

2. **Pourquoi marquer la réservation « annulée » plutôt que de supprimer la ligne ?**
   Le statut `annulee` garde l'historique. Avec une suppression, on perdrait par exemple : (1) la date d'annulation et le montant remboursé (`date_annulation`, `remboursement`), donc la preuve de ce qui a été rendu au client ; (2) le montant d'origine et les informations de la réservation (client, menu, dates, couverts), donc on ne pourrait plus répondre à un client qui conteste ou faire des statistiques. Le numéro de la réservation disparaîtrait aussi : une nouvelle demande d'annulation donnerait « numéro inconnu » au lieu de « déjà annulée ».

3. **Pourquoi passer la date du jour en paramètre plutôt que de lire l'horloge du serveur ?**
   Premier avantage : les tests sont reproductibles. Les jeux d'essai donnent le même résultat quel que soit le jour où on les passe (tous utilisent `2026-03-02`). Deuxième avantage : on peut tester les cas limites (écart de 2, 3, 7 jours, début le jour même) et simuler une autre date (cas N2-14 avec `2026-03-06`) sans changer l'horloge de l'ordinateur ni attendre. Le code est aussi plus facile à relire : il ne dépend d'aucun état caché.
