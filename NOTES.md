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
### Niveau 1

1. Les contrôles du navigateur (champ « nombre », champ « date ») peuvent être contournés : l'utilisateur peut modifier la page, ou envoyer une requête sans passer par le formulaire. Ici les champs sont en texte libre, donc seul le PHP garantit que les données sont correctes avant l'enregistrement.
2. **Où les réservations annulées sont-elles exclues, et que verrait Mme Hanta si on l'oubliait ?**
   Cette règle est appliquée dans `Disponibilite::couvertsReserves()` (fichier `src/Disponibilite.php`), par la condition `statut = 'confirmee'` dans la requête qui additionne les couverts d'un jour. Si on l'oubliait, les places d'une réservation annulée resteraient comptées comme occupées. Par exemple, le 2026-03-10, l'annulée n° 4 (50 couverts) s'ajouterait aux 80 couverts du Collège : la demande de 40 couverts du cas N1-22, qui doit être acceptée (80 + 40 = 120), serait refusée à tort. Mme Hanta verrait des refus « R4 : plus assez de places » alors que la cuisine a des places libres.
3. L'ordre fixe rend le message d'erreur prévisible : un seul refus s'affiche, toujours le même pour la même saisie. Exemple : couverts `abc` et date `2026-02-30` : R1 est refusé en premier, donc le message affiché est `R1 :`.


### Niveau 2

1. 

2. - R8 est dans la route `POST /annuler/@id` (`public/index.php`). Elle ne supprime rien : elle passe le statut à `annulee` et enregistre la date d'annulation et le remboursement.

3. 
