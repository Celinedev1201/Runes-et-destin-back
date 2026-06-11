<?php

require_once __DIR__ . '/../config/database.php';

class RuneModel
{
    public static function findAll(): array
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT * FROM rune ORDER BY id ASC"
        );

        return $query->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT * FROM rune WHERE id = ?"
        );

        $query->execute([$id]);

        $rune = $query->fetch();

        return $rune ?: null;
    }

    public static function create(array $rune): int
    {
        $database = getDatabase();

        $query = $database->prepare(
            "INSERT INTO rune (
                nom,
                symbole,
                aettir,
                description_courte,
                description_generale
            ) VALUES (?, ?, ?, ?, ?)"
        );

        $query->execute([
            $rune['nom'],
            $rune['symbole'],
            $rune['aettir'],
            $rune['description_courte'],
            $rune['description_generale']
        ]);

        return (int) $database->lastInsertId();
    }

    public static function update(int $id, array $rune): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "UPDATE rune
            SET nom = ?,
                symbole = ?,
                aettir = ?,
                description_courte = ?,
                description_generale = ?
            WHERE id = ?"
        );

        return $query->execute([
            $rune['nom'],
            $rune['symbole'],
            $rune['aettir'],
            $rune['description_courte'],
            $rune['description_generale'],
            $id
        ]);
    }

    public static function delete(int $id): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM rune WHERE id = ?"
        );

        return $query->execute([$id]);
    }

    public static function findCategoryId(string $name): ?int
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT id FROM categorie WHERE nom = ?"
        );

        $query->execute([$name]);

        $category = $query->fetch();

        return $category ? (int) $category['id'] : null;
    }

    public static function findRoleId(string $name): ?int
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT id FROM role WHERE nom = ?"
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
            "INSERT INTO interpretation (
                id_rune,
                id_categorie,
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
            "DELETE FROM interpretation WHERE id_rune = ?"
        );

        return $query->execute([$runeId]);
    }

    public static function findInterpretationsByRuneId(int $runeId): array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT
                interpretation.etat,
                categorie.nom AS categorie,
                role.nom AS role,
                interpretation.description
            FROM interpretation
            JOIN categorie
                ON interpretation.id_categorie = categorie.id
            JOIN role
                ON interpretation.id_role = role.id
            WHERE interpretation.id_rune = ?
            ORDER BY
                categorie.id ASC,
                interpretation.etat ASC,
                role.id ASC"
        );

        $query->execute([$runeId]);

        return $query->fetchAll();
    }

    public static function countRunes(): int
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT COUNT(*) AS total FROM rune"
        );

        $result = $query->fetch();

        return (int) $result['total'];
    }
}