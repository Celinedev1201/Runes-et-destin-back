<?php

require_once __DIR__ . '/../config/database.php';

class DrawModel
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

    public static function createResult(
        ?int $userId,
        int $drawId,
        int $categoryId,
        ?string $question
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
            ) VALUES (?, ?, ?, ?, 'user', NULL)"
        );

        $query->execute([
            $userId,
            $drawId,
            $categoryId,
            $question
        ]);

        return (int) $database->lastInsertId();
    }

    public static function getRandomRunes(int $limit): array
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