<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

/**
 * T5 : calcul du montant d'une réservation (règles R5, R6, R7).
 *
 * Tout est en nombres entiers (Ariary) : aucun nombre à virgule, aucun round().
 * Ordre du calcul : base -> majoration express -> remise grand groupe -> arrondi.
 * Les saisies sont supposées déjà validées par R1 à R4.
 */
final class Prix
{
    /** R5 : majoration express si l'écart est de 2 à 4 jours. */
    public const ECART_EXPRESS_MIN = 2;
    public const ECART_EXPRESS_MAX = 4;
    public const MAJORATION_EXPRESS_POURCENT = 10;

    /** R6 : remise de 10 % à partir de 100 repas. */
    public const SEUIL_GRAND_GROUPE = 100;
    public const REMISE_GRAND_GROUPE_POURCENT = 10;

    /** R7 : arrondi à la centaine d'Ariary supérieure. */
    public const ARRONDI = 100;

    /**
     * Montant d'une réservation, à partir des données du formulaire.
     * Va chercher le prix du couvert dans la table menus (requête préparée).
     */
    public static function montantReservation(
        PDO $pdo,
        string $menu,
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour
    ): int {
        $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        $prixCouvert = (int) $stmt->fetchColumn();

        $jours = self::ecartEnJours($dateDebut, $dateFin) + 1;   // premier et dernier jour compris
        $ecart = self::ecartEnJours($dateJour, $dateDebut);

        return self::calculerMontant($prixCouvert, $couverts, $jours, $ecart);
    }

    /**
     * R5 + R6 + R7 : base, majoration, remise, arrondi.
     *
     * @param int $prixCouvert prix d'un couvert (Ar)
     * @param int $couverts    couverts par jour
     * @param int $jours       nombre de jours de la période
     * @param int $ecart       jours entre la date du jour et le premier jour
     */
    public static function calculerMontant(int $prixCouvert, int $couverts, int $jours, int $ecart): int
    {
        $repas = $couverts * $jours;

        // R5 : prix de base, puis majoration express (écart de 2 à 4 jours)
        $base = $repas * $prixCouvert;
        $montant = $base;
        if ($ecart >= self::ECART_EXPRESS_MIN && $ecart <= self::ECART_EXPRESS_MAX) {
            $montant += intdiv($base * self::MAJORATION_EXPRESS_POURCENT, 100);
        }

        // R6 : remise de 10 % du montant obtenu après la majoration
        if ($repas >= self::SEUIL_GRAND_GROUPE) {
            $montant -= intdiv($montant * self::REMISE_GRAND_GROUPE_POURCENT, 100);
        }

        // R7 : arrondi à la centaine supérieure
        return self::arrondirCentaineSuperieure($montant);
    }

    /** R7 : 4 950 -> 5 000 ; 5 000 -> 5 000 ; 5 001 -> 5 100. */
    public static function arrondirCentaineSuperieure(int $montant): int
    {
        return intdiv($montant + self::ARRONDI - 1, self::ARRONDI) * self::ARRONDI;
    }

    /** Écart en jours entre deux dates AAAA-MM-JJ (sans lire l'horloge). */
    private static function ecartEnJours(string $depuis, string $jusqua): int
    {
        $a = DateTime::createFromFormat('!Y-m-d', $depuis);
        $b = DateTime::createFromFormat('!Y-m-d', $jusqua);

        return (int) $a->diff($b)->format('%r%a');
    }
}
