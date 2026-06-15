<?php

require_once __DIR__ . '/../models/DailyDrawModel.php';

class DailyDrawController
{
    public static function show()
    {
        $drawDate = self::getDailyDrawDate();

        $dailyResult = DailyDrawModel::findDailyResultByDate($drawDate);

        if (!$dailyResult) {
            $dailyResult = self::createDailyDraw($drawDate);
        }

        $positions = DailyDrawModel::findPositionsByResultId(
            (int) $dailyResult['id']
        );

        $draw = self::formatDraw($positions);

        Flight::json([
            'success' => true,
            'draw_date' => $drawDate,
            'renew_at' => '08:30',
            'draw' => $draw
        ]);
    }

    private static function createDailyDraw(string $drawDate): array
    {
        $draw = DailyDrawModel::findDrawByName('Tirage des Nornes');
        $category = DailyDrawModel::findCategoryByName('generale');

        if (!$draw || !$category) {
            Flight::json([
                'success' => false,
                'message' => 'Configuration du tirage du jour introuvable.'
            ], 500);
            exit;
        }

        $runes = DailyDrawModel::getRandomRunes(3);

        if (count($runes) < 3) {
            Flight::json([
                'success' => false,
                'message' => 'Nombre de runes insuffisant pour le tirage du jour.'
            ], 500);
            exit;
        }

        $resultId = DailyDrawModel::createDailyResult(
            (int) $draw['id'],
            (int) $category['id'],
            $drawDate
        );

        foreach ($runes as $index => $rune) {
            DailyDrawModel::createPosition(
                $resultId,
                (int) $rune['id'],
                $index + 1
            );
        }

        return [
            'id' => $resultId
        ];
    }

    private static function formatDraw(array $positions): array
    {
        $rolesByOrder = [
            1 => 'passe',
            2 => 'present',
            3 => 'futur'
        ];

        $labelsByOrder = [
            1 => 'Passé',
            2 => 'Présent',
            3 => 'Futur'
        ];

        $draw = [];

        foreach ($positions as $position) {
            $ordre = (int) $position['ordre'];

            $role = $rolesByOrder[$ordre] ?? null;
            $label = $labelsByOrder[$ordre] ?? 'Position';

            $interpretation = null;

            if ($role) {
                $interpretation = DailyDrawModel::findInterpretation(
                    (int) $position['id'],
                    'generale',
                    $role,
                    $position['etat']
                );
            }

            $draw[] = [
                'ordre' => $ordre,
                'position' => $label,
                'role' => $role,
                'rune' => [
                    'id' => (int) $position['id'],
                    'nom' => $position['nom'],
                    'symbole' => $position['symbole'],
                    'aettir' => $position['aettir'],
                    'etat' => $position['etat'],
                    'description_courte' => $position['description_courte'],
                    'description_generale' => $position['description_generale']
                ],
                'interpretation' => $interpretation
            ];
        }

        return $draw;
    }

    private static function getDailyDrawDate(): string
    {
        $now = new DateTime('now', new DateTimeZone('Europe/Paris'));

        $limit = clone $now;
        $limit->setTime(8, 30, 0);

        if ($now < $limit) {
            $now->modify('-1 day');
        }

        return $now->format('Y-m-d');
    }
}