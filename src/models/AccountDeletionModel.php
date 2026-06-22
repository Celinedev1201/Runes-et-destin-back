<?php

require_once __DIR__ . '/../config/database.php';

class AccountDeletionModel
{
    public static function create(
        int $userId,
        string $token
    ): bool {
        $database = getDatabase();

        self::deleteByUserId($userId);

        $query = $database->prepare(
            "INSERT INTO account_deletions
            (
                user_id,
                token,
                expires_at
            )
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 DAY))"
        );

        return $query->execute([
            $userId,
            $token
        ]);
    }

    public static function findValidTokens(): array
    {
        $database = getDatabase();

        $query = $database->prepare(
            "SELECT *
            FROM account_deletions
            WHERE expires_at > NOW()"
        );

        $query->execute();

        return $query->fetchAll();
    }

    public static function deleteById(
        int $id
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM account_deletions
            WHERE id = ?"
        );

        return $query->execute([$id]);
    }

    public static function deleteByUserId(
        int $userId
    ): bool {
        $database = getDatabase();

        $query = $database->prepare(
            "DELETE FROM account_deletions
            WHERE user_id = ?"
        );

        return $query->execute([$userId]);
    }
}