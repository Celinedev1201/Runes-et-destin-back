<?php

require_once __DIR__ . '/../config/database.php';

class UserModel
{
    public static function findByEmail(string $email): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT * FROM users WHERE email = ?"
        );

        $query->execute([$email]);

        return $query->fetch() ?: null;
    }

    public static function findAll(): array
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT
                id,
                firstname,
                email,
                role
            FROM users
            ORDER BY id DESC"
        );

        return $query->fetchAll();
    }

    public static function create(
        string $firstname,
        string $email,
        string $password
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "INSERT INTO users
            (
                firstname,
                email,
                password,
                role
            )
            VALUES (?, ?, ?, ?)"
        );

        return $query->execute([
            $firstname,
            $email,
            $password,
            'member'
        ]);
    }

    public static function updateRole(
        int $id,
        string $role
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "UPDATE users
            SET role = ?
            WHERE id = ?"
        );

        return $query->execute([
            $role,
            $id
        ]);
    }

    public static function deleteById(
        int $id
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM users
            WHERE id = ?"
        );

        return $query->execute([$id]);
    }
}