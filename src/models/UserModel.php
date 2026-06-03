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
}