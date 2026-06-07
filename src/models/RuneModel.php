<?php

require_once __DIR__ . '/../config/database.php';

class RuneModel
{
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
}