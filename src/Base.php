<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Connexion SQLite fournie aux étudiants. */
final class Base
{
    private const RACINE = __DIR__ . '/..';

    /** Base de l'application (fichier data/bungalows.sqlite), créée avec les données de démonstration au premier appel. */
    public static function ouvrir(): PDO
    {
        $chemin = self::RACINE . '/data/bungalows.sqlite';
        $nouvelle = !file_exists($chemin);
        $db = self::connexion('sqlite:' . $chemin);
        if ($nouvelle) {
            $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
            $db->exec(file_get_contents(self::RACINE . '/seed.sql'));
        }
        self::assurerSaisons($db);
        return $db;
    }

    /** Base vide en mémoire, avec le schéma seulement : sert aux tests. */
    public static function enMemoire(): PDO
    {
        $db = self::connexion('sqlite::memory:');
        $db->exec(file_get_contents(self::RACINE . '/schema.sql'));
        return $db;
    }

    private static function connexion(string $dsn): PDO
    {
        $db = new PDO($dsn);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');
        return $db;
    }

    private static function assurerSaisons(PDO $db): void
    {
        $db->exec(
            'CREATE TABLE IF NOT EXISTS saison (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                debut_mmdd TEXT NOT NULL,
                fin_mmdd TEXT NOT NULL,
                pourcentage INTEGER NOT NULL CHECK (pourcentage > 0)
            )'
        );

        if ((int) $db->query('SELECT COUNT(*) FROM saison')->fetchColumn() > 0) {
            return;
        }

        $db->exec(
            "INSERT INTO saison (nom, debut_mmdd, fin_mmdd, pourcentage) VALUES
                ('haute', '07-15', '09-15', 150),
                ('haute', '12-15', '01-05', 150),
                ('moyenne', '05-01', '07-14', 120),
                ('moyenne', '09-16', '11-30', 120)"
        );
    }
}
