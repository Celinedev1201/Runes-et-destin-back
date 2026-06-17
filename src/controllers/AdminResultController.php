<?php

require_once __DIR__ . '/../models/AdminResultModel.php';
require_once __DIR__ . '/../libraries/ResultPdfGenerator.php';

class AdminResultController
{
    public static function index()
    {
        $results = AdminResultModel::findAll();

        Flight::json([
            'success' => true,
            'results' => $results
        ]);
    }

    public static function show($id)
    {
        $result = AdminResultModel::findById((int) $id);

        if (!$result) {
            Flight::json([
                'success' => false,
                'message' => 'Tirage introuvable.'
            ], 404);
            return;
        }

        $runes = AdminResultModel::findRunesByResultId((int) $id);

        Flight::json([
            'success' => true,
            'result' => $result,
            'runes' => $runes
        ]);
    }

    public static function pdf($id)
    {
        $result = AdminResultModel::findById((int) $id);

        if (!$result) {
            Flight::json([
                'success' => false,
                'message' => 'Tirage introuvable.'
            ], 404);
            return;
        }

        $runes = AdminResultModel::findRunesByResultId((int) $id);

        ResultPdfGenerator::download($result, $runes);
    }

    public static function delete($id)
    {
        $result = AdminResultModel::findById((int) $id);

        if (!$result) {
            Flight::json([
                'success' => false,
                'message' => 'Tirage introuvable.'
            ], 404);
            return;
        }

        AdminResultModel::deleteById((int) $id);

        Flight::json([
            'success' => true,
            'message' => 'Tirage supprimé avec succès.'
        ]);
    }
}