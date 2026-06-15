<?php

require_once __DIR__ . '/../config/database.php';

class RuneModel
{
    public static function findAll(): array
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT * FROM runes ORDER BY id ASC"
        );

        return $query->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT * FROM runes WHERE id = ?"
        );

        $query->execute([$id]);

        $rune = $query->fetch();

        return $rune ?: null;
    }

    public static function create(array $rune): int
    {
        $database = getDatabase();

        $query = $database->prepare(
            "INSERT INTO runes (
                nom,
                symbole,
                aettir,
                etat,
                description_courte,
                description_generale
            ) VALUES (?, ?, ?, ?, ?, ?)"
        );

        $query->execute([
            $rune['nom'],
            $rune['symbole'],
            $rune['aettir'],
            $rune['etat'],
            $rune['description_courte'],
            $rune['description_generale']
        ]);

        return (int) $database->lastInsertId();
    }

    public static function update(int $id, array $rune): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "UPDATE runes
            SET nom = ?,
                symbole = ?,
                aettir = ?,
                etat = ?,
                description_courte = ?,
                description_generale = ?
            WHERE id = ?"
        );

        return $query->execute([
            $rune['nom'],
            $rune['symbole'],
            $rune['aettir'],
            $rune['etat'],
            $rune['description_courte'],
            $rune['description_generale'],
            $id
        ]);
    }

    public static function delete(int $id): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM runes WHERE id = ?"
        );

        return $query->execute([$id]);
    }

    public static function findCategoryId(string $name): ?int
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT id FROM categories WHERE nom = ?"
        );

        $query->execute([$name]);

        $category = $query->fetch();

        return $category ? (int) $category['id'] : null;
    }

    public static function findRoleId(string $name): ?int
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT id FROM roles WHERE nom = ?"
        );

        $query->execute([$name]);

        $role = $query->fetch();

        return $role ? (int) $role['id'] : null;
    }

    public static function createInterpretation(
        int $runeId,
        int $categoryId,
        int $roleId,
        string $etat,
        string $description
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "INSERT INTO interpretations (
                id_rune,
                id_category,
                id_role,
                etat,
                description
            ) VALUES (?, ?, ?, ?, ?)"
        );

        return $query->execute([
            $runeId,
            $categoryId,
            $roleId,
            $etat,
            $description
        ]);
    }

    public static function deleteInterpretations(int $runeId): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM interpretations WHERE id_rune = ?"
        );

        return $query->execute([$runeId]);
    }

    public static function findInterpretationsByRuneId(int $runeId): array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT
                interpretations.etat,
                categories.nom AS categorie,
                roles.nom AS role,
                interpretations.description
            FROM interpretations
            JOIN categories
                ON interpretations.id_category = categories.id
            JOIN roles
                ON interpretations.id_role = roles.id
            WHERE interpretations.id_rune = ?
            ORDER BY
                categories.id ASC,
                interpretations.etat ASC,
                roles.id ASC"
        );

        $query->execute([$runeId]);

        return $query->fetchAll();
    }

    public static function countRunes(): int
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT COUNT(*) AS total FROM runes"
        );

        $result = $query->fetch();

        return (int) $result['total'];
    }
}