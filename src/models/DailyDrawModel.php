<?php

require_once __DIR__ . '/../config/database.php';

class DailyDrawModel
{
    public static function findDrawByName(string $name): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT *
            FROM draws
            WHERE name = ?
            LIMIT 1"
        );

        $query->execute([$name]);

        return $query->fetch() ?: null;
    }

    public static function findCategoryByName(string $name): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT *
            FROM categories
            WHERE nom = ?
            LIMIT 1"
        );

        $query->execute([$name]);

        return $query->fetch() ?: null;
    }

    public static function findDailyResultByDate(string $drawDate): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT *
            FROM results
            WHERE type = 'daily'
            AND draw_date = ?
            LIMIT 1"
        );

        $query->execute([$drawDate]);

        return $query->fetch() ?: null;
    }

    public static function createDailyResult(
        int $drawId,
        int $categoryId,
        string $drawDate
    ): int {
        $database = getDatabase();

        $query = $database->prepare(
            "INSERT INTO results (
                id_user,
                id_draw,
                id_category,
                question,
                type,
                draw_date
            ) VALUES (
                NULL,
                ?,
                ?,
                NULL,
                'daily',
                ?
            )"
        );

        $query->execute([
            $drawId,
            $categoryId,
            $drawDate
        ]);

        return (int) $database->lastInsertId();
    }

    public static function getRandomRunes(int $limit = 3): array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT *
            FROM runes
            ORDER BY RAND()
            LIMIT {$limit}"
        );

        $query->execute();

        return $query->fetchAll();
    }

    public static function createPosition(
        int $resultId,
        int $runeId,
        int $ordre
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "INSERT INTO positions (
                id_result,
                id_rune,
                ordre
            ) VALUES (?, ?, ?)"
        );

        return $query->execute([
            $resultId,
            $runeId,
            $ordre
        ]);
    }

    public static function findPositionsByResultId(int $resultId): array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT
                positions.ordre,
                runes.id,
                runes.nom,
                runes.symbole,
                runes.aettir,
                runes.etat,
                runes.description_courte,
                runes.description_generale
            FROM positions
            JOIN runes
                ON positions.id_rune = runes.id
            WHERE positions.id_result = ?
            ORDER BY positions.ordre ASC"
        );

        $query->execute([$resultId]);

        return $query->fetchAll();
    }

    public static function findInterpretation(
        int $runeId,
        string $categoryName,
        string $roleName,
        string $etat
    ): ?string {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT interpretations.description
            FROM interpretations
            JOIN categories
                ON interpretations.id_category = categories.id
            JOIN roles
                ON interpretations.id_role = roles.id
            WHERE interpretations.id_rune = ?
            AND categories.nom = ?
            AND roles.nom = ?
            AND interpretations.etat = ?
            LIMIT 1"
        );

        $query->execute([
            $runeId,
            $categoryName,
            $roleName,
            $etat
        ]);

        $result = $query->fetch();

        return $result ? $result['description'] : null;
    }
}