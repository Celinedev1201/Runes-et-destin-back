<?php

require_once __DIR__ . '/../config/database.php';

class AdminResultModel
{
    public static function findAll(): array
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT
                results.id,
                results.id_user,
                results.question,
                results.type,
                results.draw_date,
                results.created_at,
                draws.name AS draw_name,
                draws.nb_runes,
                categories.nom AS category_name,
                users.firstname AS user_firstname,
                users.email AS user_email
            FROM results
            LEFT JOIN users
                ON results.id_user = users.id
            JOIN draws
                ON results.id_draw = draws.id
            JOIN categories
                ON results.id_category = categories.id
            ORDER BY results.created_at DESC"
        );

        return $query->fetchAll();
    }

    public static function findById(int $resultId): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT
                results.id,
                results.id_user,
                results.question,
                results.type,
                results.draw_date,
                results.created_at,
                draws.name AS draw_name,
                draws.nb_runes,
                categories.id AS category_id,
                categories.nom AS category_name,
                users.firstname AS user_firstname,
                users.email AS user_email
            FROM results
            LEFT JOIN users
                ON results.id_user = users.id
            JOIN draws
                ON results.id_draw = draws.id
            JOIN categories
                ON results.id_category = categories.id
            WHERE results.id = ?"
        );

        $query->execute([$resultId]);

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

    public static function deleteById(int $resultId): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM results
            WHERE id = ?"
        );

        return $query->execute([$resultId]);
    }

    public static function count(): int
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT COUNT(*) AS total
            FROM results"
        );

        $result = $query->fetch();

        return (int) $result['total'];
    }
}