<?php

require_once __DIR__ . '/../config/jwt.php';
require_once __DIR__ . '/../models/UserModel.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

class JwtMiddleware
{
    public static function authenticate()
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if ($authHeader === '') {
            Flight::json([
                'success' => false,
                'message' => 'Token manquant.'
            ], 401);
            return false;
        }

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            Flight::json([
                'success' => false,
                'message' => 'Format du token invalide.'
            ], 401);
            return false;
        }

        try {
            $token = JWT::decode(
                $matches[1],
                new Key(getJwtSecret(), 'HS256')
            );

            $userId = (int) ($token->id ?? 0);

            if ($userId <= 0) {
                Flight::json([
                    'success' => false,
                    'message' => 'Token invalide.'
                ], 401);
                return false;
            }

            $dbUser = UserModel::findById($userId);

            if (!$dbUser) {
                Flight::json([
                    'success' => false,
                    'message' => 'Utilisateur introuvable.'
                ], 401);
                return false;
            }

            $tokenRole = $token->role ?? '';
            $dbRole = $dbUser['role'] ?? '';

            if ($tokenRole !== $dbRole) {
                Flight::json([
                    'success' => false,
                    'message' => 'Accès refusé.'
                ], 403);
                return false;
            }

            return $dbUser;
        } catch (ExpiredException) {
            Flight::json([
                'success' => false,
                'message' => 'Session expirée.'
            ], 401);
            return false;
        } catch (Exception) {
            Flight::json([
                'success' => false,
                'message' => 'Token invalide.'
            ], 401);
            return false;
        }
    }

    public static function admin()
    {
        $user = self::authenticate();

        if (!$user) {
            return false;
        }

        if (($user['role'] ?? '') !== 'admin') {
            Flight::json([
                'success' => false,
                'message' => 'Accès admin refusé.'
            ], 403);
            return false;
        }

        return $user;
    }

    public static function member()
    {
        $user = self::authenticate();

        if (!$user) {
            return false;
        }

        if (!in_array(($user['role'] ?? ''), ['member', 'admin'], true)) {
            Flight::json([
                'success' => false,
                'message' => 'Accès membre refusé.'
            ], 403);
            return false;
        }

        return $user;
    }

    public static function optional()
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if ($authHeader === '') {
            return null;
        }

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            return null;
        }

        try {
            return JWT::decode(
                $matches[1],
                new Key(getJwtSecret(), 'HS256')
            );
        } catch (Exception) {
            return null;
        }
    }
}