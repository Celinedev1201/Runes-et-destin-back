<?php

require_once __DIR__ . '/../config/database.php';

class UserModel
{
    public static function findByEmail(string $email): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT * FROM users
            WHERE email = ?"
        );

        $query->execute([$email]);

        return $query->fetch() ?: null;
    }

public static function findById(int $id): ?array
{
    $database = getDatabase();

    $query = $database->prepare(
        "SELECT * FROM users
        WHERE id = ?"
    );

    $query->execute([$id]);

    return $query->fetch() ?: null;
}


    public static function findByVerificationToken(string $token): ?array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT * FROM users
            WHERE email_verification_token = ?"
        );

        $query->execute([$token]);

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
                role,
                email_verified_at
            FROM users
            ORDER BY id DESC"
        );

        return $query->fetchAll();
    }

    public static function create(
        string $firstname,
        string $email,
        string $password,
        string $verificationToken,
        string $verificationExpiresAt
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "INSERT INTO users
            (
                firstname,
                email,
                password,
                role,
                email_verification_token,
                email_verification_expires_at
            )
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        return $query->execute([
            $firstname,
            $email,
            $password,
            'member',
            $verificationToken,
            $verificationExpiresAt
        ]);
    }

    public static function verifyEmail(int $id): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "UPDATE users
            SET email_verified_at = NOW(),
                email_verification_token = NULL,
                email_verification_expires_at = NULL
            WHERE id = ?"
        );

        return $query->execute([$id]);
    }

    public static function deleteExpiredUnverifiedUsers(): bool
    {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM users
            WHERE email_verified_at IS NULL
            AND email_verification_expires_at IS NOT NULL
            AND email_verification_expires_at < NOW()"
        );

        return $query->execute();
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

    public static function updatePassword(
        int $id,
        string $password
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "UPDATE users
            SET password = ?
            WHERE id = ?"
        );

        return $query->execute([
            $password,
            $id
        ]);
    }

    public static function count(): int
    {
        $database = getDatabase();

        $query = $database->query(
            "SELECT COUNT(*) AS total
            FROM users"
        );

        $result = $query->fetch();

        return (int) $result['total'];
    }
}