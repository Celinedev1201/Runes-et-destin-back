<?php

class UserModel
{
    private static array $users = [
        [
            'id' => 1,
            'email' => 'admin@runes.fr',
            'password' => 'cece1201',
            'role' => 'admin'
        ],
        [
            'id' => 2,
            'email' => 'membre@runes.fr',
            'password' => 'membre123',
            'role' => 'member'
        ]
    ];

    public static function findByEmail($email)
    {
        foreach (self::$users as $user) {
            if ($user['email'] === $email) {
                return $user;
            }
        }

        return null;
    }
}