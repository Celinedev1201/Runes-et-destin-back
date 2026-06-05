<?php

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../config/jwt.php';

use Firebase\JWT\JWT;

class AuthController
{
    public static function register()
    {
        $data = Flight::request()->data;

        $firstname = trim($data->firstname ?? '');
        $email = trim($data->email ?? '');
        $password = $data->password ?? '';

        if ($firstname === '' || $email === '' || $password === '') {
            Flight::json([
                'success' => false,
                'message' => 'Tous les champs sont obligatoires.'
            ], 400);
            return;
        }

        if (strlen($firstname) < 2) {
            Flight::json([
                'success' => false,
                'message' => 'Le prénom doit contenir au moins 2 caractères.'
            ], 400);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::json([
                'success' => false,
                'message' => 'Email invalide.'
            ], 400);
            return;
        }

        if (strlen($password) < 8) {
            Flight::json([
                'success' => false,
                'message' => 'Le mot de passe doit contenir au moins 8 caractères.'
            ], 400);
            return;
        }

        if (UserModel::findByEmail($email)) {
            Flight::json([
                'success' => false,
                'message' => 'Cet email est déjà utilisé.'
            ], 409);
            return;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $created = UserModel::create(
            $firstname,
            $email,
            $hashedPassword
        );

        if (!$created) {
            Flight::json([
                'success' => false,
                'message' => 'Erreur lors de la création du compte.'
            ], 500);
            return;
        }

        Flight::json([
            'success' => true,
            'message' => 'Votre compte a été créé avec succès.'
        ]);
    }

    public static function login()
    {
        $data = Flight::request()->data;

        $email = trim($data->email ?? '');
        $password = $data->password ?? '';

        if ($email === '' || $password === '') {
            Flight::json([
                'success' => false,
                'message' => 'Email et mot de passe obligatoires.'
            ], 400);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::json([
                'success' => false,
                'message' => 'Email invalide.'
            ], 400);
            return;
        }

        $user = UserModel::findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            Flight::json([
                'success' => false,
                'message' => 'Identifiants incorrects.'
            ], 401);
            return;
        }

        $payload = [
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + 3600
        ];

        $token = JWT::encode(
            $payload,
            getJwtSecret(),
            'HS256'
        );

        unset($user['password']);

        Flight::json([
            'success' => true,
            'message' => 'Connexion réussie.',
            'user' => $user,
            'token' => $token
        ]);
    }
}