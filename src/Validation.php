<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

final class Validation
{
    // R1 : nom, couverts, menu
    public static function verifierR1(PDO $pdo, string $client, string $couverts, string $menu): ?string
    {
        $client = trim($client);
        $longueur = mb_strlen($client);
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        // "12,5", "abc", "" refusés ; ctype_digit n'accepte que des chiffres
        if (!ctype_digit($couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts doit être un entier de 1 à 50.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    // Une date AAAA-MM-JJ qui existe vraiment, sinon null
    public static function lireDate(string $texte): ?DateTime
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);
        if ($d === false || $d->format('Y-m-d') !== $texte) {
            return null;
        }

        return $d;
    }

    // R2 : dates correctes, fin >= début, durée <= 5 jours
    public static function verifierR2(string $dateDebut, string $dateFin): ?string
    {
        $debut = self::lireDate($dateDebut);
        $fin = self::lireDate($dateFin);
        if ($debut === null || $fin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }

        $ecart = (int) $debut->diff($fin)->format('%r%a');
        if ($ecart < 0) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if ($ecart + 1 > 5) {
            return 'R2 : la durée est d\'au plus 5 jours.';
        }

        return null;
    }
}