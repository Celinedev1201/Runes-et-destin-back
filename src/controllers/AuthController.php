<?php

require_once __DIR__ . '/../Models/UserModel.php';

class AuthController
{
    public static function login()
    {
        $data = Flight::request()->data;
        $user = UserModel::findByEmail($data->email ?? '');

        if (!$user || $user['password'] !== ($data->password ?? '')) {
            Flight::json([
                'success' => false,
                'message' => 'Identifiants incorrects'
            ], 401);
            return;
        }

        unset($user['password']);

        Flight::json([
            'success' => true,
            'message' => 'Connexion réussie',
            'user' => $user
        ]);
    }
}