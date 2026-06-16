<?php

require_once __DIR__ . '/../models/MemberResultModel.php';

class MemberResultController
{
    public static function index($user)
    {
        $results = MemberResultModel::findByUserId((int) $user->id);

        Flight::json([
            'success' => true,
            'results' => $results
        ]);
    }

    public static function show($id, $user)
    {
        $result = MemberResultModel::findByIdAndUserId(
            (int) $id,
            (int) $user->id
        );

        if (!$result) {
            Flight::json([
                'success' => false,
                'message' => 'Tirage introuvable.'
            ], 404);
            return;
        }

        $runes = MemberResultModel::findRunesByResultId((int) $id);

        Flight::json([
            'success' => true,
            'result' => $result,
            'runes' => $runes
        ]);
    }

    public static function delete($id, $user)
    {
        $result = MemberResultModel::findByIdAndUserId(
            (int) $id,
            (int) $user->id
        );

        if (!$result) {
            Flight::json([
                'success' => false,
                'message' => 'Tirage introuvable.'
            ], 404);
            return;
        }

        MemberResultModel::deleteByIdAndUserId(
            (int) $id,
            (int) $user->id
        );

        Flight::json([
            'success' => true,
            'message' => 'Tirage supprimé avec succès.'
        ]);
    }
}