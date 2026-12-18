<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

/**
 * T3 : règles R3 (délai de préparation) et R4 (disponibilité).
 *
 * Les saisies sont supposées déjà validées par R1 et R2 :
 * les dates sont au format AAAA-MM-JJ et existent vraiment.
 * Chaque contrôle renvoie null si la règle est respectée,
 * sinon le message d'erreur (qui commence par le numéro de la règle).
 */
final class Disponibilite
{
    /** Nombre maximum de couverts que la cuisine peut servir par jour. */
    public const CAPACITE_PAR_JOUR = 120;

    /** Le premier jour doit tomber au moins 2 jours après la date du jour. */
    public const DELAI_MINIMUM_JOURS = 2;

    /**
     * R3 : le premier jour est-il au moins 2 jours après la date du jour ?
     * La date du jour vient du formulaire : on ne lit jamais l'horloge.
     */
    public static function controlerDelai(string $dateJour, string $dateDebut): ?string
    {
        $ecart = self::ecartEnJours($dateJour, $dateDebut);

        if ($ecart < self::DELAI_MINIMUM_JOURS) {
            return 'R3 : la réservation doit commencer au moins '
                . self::DELAI_MINIMUM_JOURS
                . ' jours après la date du jour.';
        }

        return null;
    }

    /**
     * R4 : pour chaque jour de la période,
     * couverts déjà réservés + couverts demandés <= 120.
     * Un seul jour en dépassement suffit pour refuser toute la demande.
     */
    public static function controlerDisponibilite(
        PDO $pdo,
        string $dateDebut,
        string $dateFin,
        int $couverts
    ): ?string {
        $jour = self::creerDate($dateDebut);
        $dernier = self::creerDate($dateFin);

        while ($jour <= $dernier) {
            $texte = $jour->format('Y-m-d');
            $reserves = self::couvertsReserves($pdo, $texte);

            if ($reserves + $couverts > self::CAPACITE_PAR_JOUR) {
                $restant = max(0, self::CAPACITE_PAR_JOUR - $reserves);

                return "R4 : plus assez de places le $texte "
                    . "($reserves couverts déjà réservés sur "
                    . self::CAPACITE_PAR_JOUR
                    . ", il reste $restant places).";
            }

            $jour->modify('+1 day');
        }

        return null;
    }

    /**
     * Somme des couverts des réservations CONFIRMÉES dont la période contient ce jour.
     * Les réservations annulées ne comptent pas.
     */
    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour
               AND date_fin   >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /** Écart en jours entre deux dates (négatif si la seconde est avant la première). */
    private static function ecartEnJours(string $depuis, string $jusqua): int
    {
        return (int) self::creerDate($depuis)->diff(self::creerDate($jusqua))->format('%r%a');
    }

    /** Crée une date à minuit à partir d'un texte AAAA-MM-JJ (sans lire l'horloge). */
    private static function creerDate(string $texte): DateTime
    {
        return DateTime::createFromFormat('!Y-m-d', $texte);
    }
}
