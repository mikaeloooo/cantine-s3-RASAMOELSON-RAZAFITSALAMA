<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// T1 : réservation (R1 et R2 ici, R3 et R4 à ajouter par B)
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $client = trim((string) ($donnees['client'] ?? ''));
    $menu = (string) ($donnees['menu'] ?? '');
    $couverts = (string) ($donnees['couverts'] ?? '');
    $dateDebut = (string) ($donnees['date_debut'] ?? '');
    $dateFin = (string) ($donnees['date_fin'] ?? '');
    $dateJour = (string) ($donnees['date_jour'] ?? '');

    $erreur = Validation::verifierR1($pdo, $client, $couverts, $menu);
    $erreur ??= Validation::verifierR2($dateDebut, $dateFin);
    // R3 puis R4 de Mickael (T3) seront ajoutées ici

    $message = $erreur;
    $type = 'erreur';

    if ($erreur === null) {
        $stmt = $pdo->prepare(
            'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :debut, :fin, 0, \'confirmee\', :jour)'
        );
        $stmt->execute([
            ':client' => $client,
            ':menu' => $menu,
            ':couverts' => (int) $couverts,
            ':debut' => $dateDebut,
            ':fin' => $dateFin,
            ':jour' => $dateJour,
        ]);
        $message = 'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée.';
        $type = 'succes';
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $donnees,
        'dateJour' => $dateJour !== '' ? $dateJour : '2026-03-02',
    ]);
});

// T6 : annulation avec remboursement (R8)
Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $dateJour = (string) ($donnees['date_jour'] ?? '');

    $message = null;
    $type = 'erreur';

    $jour = Validation::lireDate($dateJour);

    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $reservation = $stmt->fetch();

    if ($jour === null) {
        $message = 'R8 : la date du jour doit être au format AAAA-MM-JJ.';
    } elseif ($reservation === false) {
        $message = 'R8 : réservation introuvable.';
    } elseif ($reservation['statut'] === 'annulee') {
        $message = 'R8 : cette réservation est déjà annulée.';
    } else {
        $debut = Validation::lireDate((string) $reservation['date_debut']);
        $ecart = (int) $jour->diff($debut)->format('%r%a');

        if ($ecart < 0) {
            $message = 'R8 : cette réservation a déjà commencé, annulation impossible.';
        } else {
            $pourcentage = 0;
            if ($ecart >= 7) {
                $pourcentage = 100;
            } elseif ($ecart >= 3) {
                $pourcentage = 50;
            }
            $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

            $stmt = $pdo->prepare(
                'UPDATE reservations
                 SET statut = \'annulee\', date_annulation = :jour, remboursement = :rembt
                 WHERE id = :id'
            );
            $stmt->execute([
                ':jour' => $dateJour,
                ':rembt' => $remboursement,
                ':id' => $reservation['id'],
            ]);

            $message = 'Réservation n° ' . $reservation['id'] . ' annulée. Remboursement : '
                . number_format($remboursement, 0, '', ' ') . ' Ar (' . $pourcentage . ' %).';
            $type = 'succes';
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => [],
        'dateJour' => $dateJour !== '' ? $dateJour : '2026-03-02',
    ]);
});

Flight::start();