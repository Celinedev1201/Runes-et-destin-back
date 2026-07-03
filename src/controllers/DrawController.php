<?php

require_once __DIR__ . '/../models/DrawModel.php';
require_once __DIR__ . '/../middlewares/JwtMiddleware.php';

class DrawController
{
    private const MAX_QUESTION_LENGTH = 255;

    public static function nornes()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $question = trim($data['question'] ?? '');
        $categoryName = trim($data['category'] ?? '');

        if ($question !== '' && mb_strlen($question) > self::MAX_QUESTION_LENGTH) {
            Flight::json([
                'success' => false,
                'message' => 'La question est trop longue.'
            ], 400);
            return;
        }

        if ($categoryName === '') {
            Flight::json([
                'success' => false,
                'message' => 'Le domaine du tirage est obligatoire.'
            ], 400);
            return;
        }

        $draw = DrawModel::findDrawByName('Tirage des Nornes');
        $category = DrawModel::findCategoryByName($categoryName);

        if (!$draw || !$category) {
            Flight::json([
                'success' => false,
                'message' => 'Configuration du tirage introuvable.'
            ], 500);
            return;
        }

        $runes = DrawModel::getRandomRunes(3);

        if (count($runes) < 3) {
            Flight::json([
                'success' => false,
                'message' => 'Nombre de runes insuffisant pour réaliser ce tirage.'
            ], 500);
            return;
        }

        $user = JwtMiddleware::optional();
        $resultId = null;

        if ($user) {
            $resultId = DrawModel::createResult(
                (int) $user->id,
                (int) $draw['id'],
                (int) $category['id'],
                $question !== '' ? $question : null
            );
        }

        $rolesByOrder = [
            1 => 'passe',
            2 => 'present',
            3 => 'futur'
        ];

        $positionsByOrder = [
            1 => 'Passé',
            2 => 'Présent',
            3 => 'Futur'
        ];

        $result = [];

        foreach ($runes as $index => $rune) {
            $ordre = $index + 1;
            $role = $rolesByOrder[$ordre];

            if ($resultId !== null) {
                DrawModel::createPosition(
                    $resultId,
                    (int) $rune['id'],
                    $ordre
                );
            }

            $interpretation = DrawModel::findInterpretation(
                (int) $rune['id'],
                $categoryName,
                $role,
                $rune['etat']
            );

            $result[] = [
                'ordre' => $ordre,
                'position' => $positionsByOrder[$ordre],
                'role' => $role,
                'rune' => [
                    'id' => (int) $rune['id'],
                    'nom' => $rune['nom'],
                    'symbole' => $rune['symbole'],
                    'aettir' => $rune['aettir'],
                    'etat' => $rune['etat'],
                    'description_courte' => $rune['description_courte'],
                    'description_generale' => $rune['description_generale']
                ],
                'interpretation' => $interpretation
            ];
        }

        Flight::json([
            'success' => true,
            'message' => 'Tirage des Nornes réalisé.',
            'result_id' => $resultId,
            'question' => $question,
            'category' => $categoryName,
            'draw' => $result
        ], 201);
    }

    public static function odin()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $question = trim($data['question'] ?? '');
        $categoryName = trim($data['category'] ?? '');

        if ($question !== '' && mb_strlen($question) > self::MAX_QUESTION_LENGTH) {
            Flight::json([
                'success' => false,
                'message' => 'La question est trop longue.'
            ], 400);
            return;
        }

        if ($categoryName === '') {
            Flight::json([
                'success' => false,
                'message' => 'Le domaine du tirage est obligatoire.'
            ], 400);
            return;
        }

       $draw = DrawModel::findDrawByName('Le Cercle d’Odin');
$category = DrawModel::findCategoryByName($categoryName);

        if (!$draw || !$category) {
            Flight::json([
                'success' => false,
                'message' => 'Configuration du tirage introuvable.'
            ], 500);
            return;
        }

        $runes = DrawModel::getRandomRunes(9);

        if (count($runes) < 9) {
            Flight::json([
                'success' => false,
                'message' => 'Nombre de runes insuffisant pour réaliser ce tirage.'
            ], 500);
            return;
        }

        $user = JwtMiddleware::optional();
        $resultId = null;

        if ($user) {
            $resultId = DrawModel::createResult(
                (int) $user->id,
                (int) $draw['id'],
                (int) $category['id'],
                $question !== '' ? $question : null
            );
        }

        $rolesByOrder = [
            1 => 'origine',
            2 => 'passe',
            3 => 'present',
            4 => 'obstacle',
            5 => 'aide',
            6 => 'conseil',
            7 => 'futur',
            8 => 'synthese',
            9 => 'synthese'
        ];

        $positionsByOrder = [
            1 => 'Situation actuelle',
            2 => 'Racine du problème',
            3 => 'Passé influent',
            4 => 'Obstacle caché',
            5 => 'Aide disponible',
            6 => 'Conseil d\'Odin',
            7 => 'Évolution proche',
            8 => 'Résultat probable',
            9 => 'Message d\'Odin'
        ];

        $result = [];

        foreach ($runes as $index => $rune) {
            $ordre = $index + 1;
            $role = $rolesByOrder[$ordre];

            if ($resultId !== null) {
                DrawModel::createPosition(
                    $resultId,
                    (int) $rune['id'],
                    $ordre
                );
            }

            $interpretation = DrawModel::findInterpretation(
                (int) $rune['id'],
                $categoryName,
                $role,
                $rune['etat']
            );

            $result[] = [
                'ordre' => $ordre,
                'position' => $positionsByOrder[$ordre],
                'role' => $role,
                'rune' => [
                    'id' => (int) $rune['id'],
                    'nom' => $rune['nom'],
                    'symbole' => $rune['symbole'],
                    'aettir' => $rune['aettir'],
                    'etat' => $rune['etat'],
                    'description_courte' => $rune['description_courte'],
                    'description_generale' => $rune['description_generale']
                ],
                'interpretation' => $interpretation
            ];
        }

        Flight::json([
            'success' => true,
            'message' => 'Le Cercle d\'Odin a été réalisé.',
            'result_id' => $resultId,
            'question' => $question,
            'category' => $categoryName,
            'draw' => $result
        ], 201);
    }
}