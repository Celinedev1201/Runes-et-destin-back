<?php

require_once __DIR__ . '/../models/RuneModel.php';

class RuneController
{
    public static function create()
    {
        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        $runeData = $data['rune'] ?? [];
        $interpretations = $data['interpretations'] ?? [];

        $rune = [
            'nom' => trim($runeData['nom'] ?? ''),
            'symbole' => trim($runeData['symbole'] ?? ''),
            'aettir' => trim($runeData['aettir'] ?? ''),
            'description_courte' => trim($runeData['description_courte'] ?? ''),
            'description_generale' => trim($runeData['description_generale'] ?? '')
        ];

        if (
            $rune['nom'] === '' ||
            $rune['symbole'] === '' ||
            $rune['aettir'] === '' ||
            $rune['description_courte'] === '' ||
            $rune['description_generale'] === ''
        ) {
            Flight::json([
                'success' => false,
                'message' => 'Tous les champs de la rune sont obligatoires.'
            ], 400);
            return;
        }

        $runeId = RuneModel::create($rune);
        $createdInterpretations = 0;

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

            $createdInterpretations++;
        }

        Flight::json([
            'success' => true,
            'message' => 'Rune et interprétations créées avec succès.',
            'rune_id' => $runeId,
            'interpretations_created' => $createdInterpretations
        ], 201);
    }
}