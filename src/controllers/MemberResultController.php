<?php

require_once __DIR__ . '/../models/MemberResultModel.php';
require_once __DIR__ . '/../libraries/ResultPdfGenerator.php';

class MemberResultController
{
    public static function index($user)
    {
        $results = MemberResultModel::findByUserId(self::userId($user));

        Flight::json([
            'success' => true,
            'results' => $results
        ]);
    }

    public static function show($id, $user)
    {
        $result = MemberResultModel::findByIdAndUserId(
            (int) $id,
            self::userId($user)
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

    public static function pdf($id, $user)
    {
        $result = MemberResultModel::findByIdAndUserId(
            (int) $id,
            self::userId($user)
        );

        if (!$result) {
            Flight::json([
                'success' => false,
                'message' => 'Tirage introuvable.'
            ], 404);
            return;
        }

        $runes = MemberResultModel::findRunesByResultId((int) $id);

        ResultPdfGenerator::download($result, $runes);
    }

    public static function delete($id, $user)
    {
        $result = MemberResultModel::findByIdAndUserId(
            (int) $id,
            self::userId($user)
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
            self::userId($user)
        );

        Flight::json([
            'success' => true,
            'message' => 'Tirage supprimé avec succès.'
        ]);
    }

    private static function userId($user): int
    {
        return (int) (is_array($user) ? ($user['id'] ?? 0) : ($user->id ?? 0));
    }
}
