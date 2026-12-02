<?php

require_once __DIR__ . '/../models/UserModel.php';

class UserController
{
    public static function index()
    {
        $users = UserModel::findAll();

        Flight::json([
            'success' => true,
            'users' => $users
        ]);
    }

    public static function updateRole($id)
    {
        $data = Flight::request()->data;

        $role = $data->role ?? '';

        if (!in_array($role, ['admin', 'member'])) {
            Flight::json([
                'success' => false,
                'message' => 'Rôle invalide.'
            ], 400);

            return;
        }

        if (UserModel::findById((int) $id) === null) {
            Flight::json([
                'success' => false,
                'message' => 'Utilisateur introuvable.'
            ], 404);
            return;
        }

        $updated = UserModel::updateRole(
            (int) $id,
            $role
        );

        Flight::json([
            'success' => $updated,
            'message' => $updated
                ? 'Rôle mis à jour.'
                : 'Erreur lors de la mise à jour.'
        ]);
    }

    public static function delete($id)
    {
        if (UserModel::findById((int) $id) === null) {
            Flight::json([
                'success' => false,
                'message' => 'Utilisateur introuvable.'
            ], 404);
            return;
        }

        $deleted = UserModel::deleteById(
            (int) $id
        );

        Flight::json([
            'success' => $deleted,
            'message' => $deleted
                ? 'Utilisateur supprimé.'
                : 'Erreur lors de la suppression.'
        ]);
    }
}