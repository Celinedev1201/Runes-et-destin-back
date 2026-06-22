<?php

require_once __DIR__ . '/../config/database.php';

class MemberResultModel
{
    public static function findByUserId(int $userId): array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT
                results.id,
                results.question,
                results.type,
                results.draw_date,
                results.created_at,
                draws.name AS draw_name,
                draws.nb_runes,
                categories.nom AS category_name
            FROM results
            JOIN draws
                ON results.id_draw = draws.id
            JOIN categories
                ON results.id_category = categories.id
            WHERE results.id_user = ?
            AND results.type = 'user'
            ORDER BY results.created_at DESC"
        );

        $query->execute([$userId]);

        return $query->fetchAll();
    }

    public static function findByIdAndUserId(int $resultId, int $userId): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT
                results.id,
                results.question,
                results.type,
                results.draw_date,
                results.created_at,
                draws.name AS draw_name,
                draws.nb_runes,
                categories.id AS category_id,
                categories.nom AS category_name
            FROM results
            JOIN draws
                ON results.id_draw = draws.id
            JOIN categories
                ON results.id_category = categories.id
            WHERE results.id = ?
            AND results.id_user = ?
            AND results.type = 'user'"
        );

        $query->execute([$resultId, $userId]);

        $result = $query->fetch();

        return $result ?: null;
    }

    public static function findRunesByResultId(int $resultId): array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT
                positions.id,
                positions.ordre,
                runes.id AS rune_id,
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

    public static function deleteByIdAndUserId(int $resultId, int $userId): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM results
            WHERE id = ?
            AND id_user = ?
            AND type = 'user'"
        );

        return $query->execute([$resultId, $userId]);
    }

    public static function createResult(
        int $userId,
        int $drawId,
        int $categoryId,
        ?string $question = null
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
            ) VALUES (?, ?, ?, ?, 'user', CURDATE())"
        );

        $query->execute([
            $userId,
            $drawId,
            $categoryId,
            $question
        ]);

        return (int) $database->lastInsertId();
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

    public static function deleteByUserId(int $userId): bool
{
    $database = getDatabase();

    /*
     * On supprime d'abord les positions liées
     * aux résultats du membre.
     */
    $query = $database->prepare(
        "DELETE positions
        FROM positions
        INNER JOIN results
            ON positions.id_result = results.id
        WHERE results.id_user = ?
        AND results.type = 'user'"
    );

    $query->execute([$userId]);

    /*
     * Puis on supprime les résultats.
     */
    $query = $database->prepare(
        "DELETE FROM results
        WHERE id_user = ?
        AND type = 'user'"
    );

    return $query->execute([$userId]);
}
}