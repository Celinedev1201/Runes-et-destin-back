<?php

require_once __DIR__ . '/../models/RuneModel.php';
require_once __DIR__ . '/../models/AdminResultModel.php';
require_once __DIR__ . '/../models/UserModel.php';

class RuneController
{
    public static function index()
    {
        Flight::json([
            'success' => true,
            'runes' => RuneModel::findAll()
        ]);
    }

    public static function show($id)
    {
        $rune = RuneModel::findById((int) $id);

        if (!$rune) {
            Flight::json([
                'success' => false,
                'message' => 'Rune introuvable.'
            ], 404);
            return;
        }

        $interpretations = [];

        foreach (RuneModel::findInterpretationsByRuneId((int) $id) as $item) {
            $key = $item['etat'] . '_' . $item['categorie'] . '_' . $item['role'];
            $interpretations[$key] = $item['description'];
        }

        Flight::json([
            'success' => true,
            'rune' => $rune,
            'interpretations' => $interpretations
        ]);
    }

    public static function stats()
    {
        Flight::json([
            'success' => true,
            'runes' => RuneModel::countRunes(),
            'runes_total' => 49,
            'draws' => AdminResultModel::count(),
            'users' => UserModel::count(),
            'active_runes' => RuneModel::countRunes()
        ]);
    }

    public static function create()
    {
        self::save();
    }

    public static function update($id)
    {
        self::save((int) $id);
    }

    public static function delete($id)
    {
        $deleted = RuneModel::delete((int) $id);

        Flight::json([
            'success' => $deleted,
            'message' => $deleted ? 'Rune supprimée.' : 'Erreur suppression.'
        ]);
    }

    private static function save(?int $id = null)
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $runeData = $data['rune'] ?? [];
        $interpretations = $data['interpretations'] ?? [];

        $etat = trim($runeData['etat'] ?? 'droite');

        if (!in_array($etat, ['droite', 'renversee'], true)) {
            Flight::json([
                'success' => false,
                'message' => 'État de la rune invalide.'
            ], 400);
            return;
        }

        $rune = [
            'nom' => trim($runeData['nom'] ?? ''),
            'symbole' => trim($runeData['symbole'] ?? ''),
            'aettir' => trim($runeData['aettir'] ?? ''),
            'etat' => $etat,
            'description_courte' => trim($runeData['description_courte'] ?? ''),
            'description_generale' => trim($runeData['description_generale'] ?? '')
        ];

        if (in_array('', $rune, true)) {
            Flight::json([
                'success' => false,
                'message' => 'Tous les champs de la rune sont obligatoires.'
            ], 400);
            return;
        }

        if ($id === null) {
            $runeId = RuneModel::create($rune);
        } else {
            RuneModel::update($id, $rune);
            RuneModel::deleteInterpretations($id);
            $runeId = $id;
        }

        $count = self::saveInterpretations($runeId, $interpretations);

        Flight::json([
            'success' => true,
            'message' => $id ? 'Rune modifiée.' : 'Rune créée.',
            'rune_id' => $runeId,
            'interpretations_created' => $count
        ], $id ? 200 : 201);
    }

    private static function saveInterpretations(int $runeId, array $interpretations): int
    {
        $count = 0;

        foreach ($interpretations as $key => $description) {
            $description = trim($description);

            if ($description === '') {
                continue;
            }

            $parts = explode('_', $key);

            if (count($parts) !== 3) {
                continue;
            }

            [$etat, $categorieName, $roleName] = $parts;

            if (!in_array($etat, ['droite', 'renversee'], true)) {
                continue;
            }

            $categorieId = RuneModel::findCategoryId($categorieName);
            $roleId = RuneModel::findRoleId($roleName);

            if (!$categorieId || !$roleId) {
                continue;
            }

            RuneModel::createInterpretation(
                $runeId,
                $categorieId,
                $roleId,
                $etat,
                $description
            );

            $count++;
        }

        return $count;
    }
}