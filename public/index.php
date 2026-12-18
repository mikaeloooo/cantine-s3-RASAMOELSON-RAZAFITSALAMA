<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Validation;                       // AJOUT 1

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    // ... inchangé ...
});

// AJOUT 2 : T1, route POST /reserver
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

Flight::start();