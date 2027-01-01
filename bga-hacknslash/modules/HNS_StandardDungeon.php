<?php

final class HNS_StandardDungeon
{
    public const LEVELS_BY_DECK = [
        'dungeon_5' => [1, 2, 3],
        'dungeon_7' => [4, 5, 6, 7],
        'boss' => [8],
    ];

    private const TERRAIN_BY_SYMBOL = ['#' => 'wall', 'o' => 'pillar', '_' => 'hole', '^' => 'spikes', 'E' => 'entry', 'X' => 'exit'];
    private const SLOT_BY_SYMBOL = ['a' => 1, 'A' => 2, 'b' => 3, 'B' => 4, 'c' => 5, 'C' => 6, 'd' => 7];

    /**
     * @param array<string, list<array<string, array{name:string, map:list<string>}>>> $rooms
     * @return array<int, array{room:string, mirror:bool}>
     */
    public static function drawPlan(array $rooms, int $seed): array
    {
        $rng = new HNS_SeededRandom($seed);
        $plan = [];
        foreach (self::LEVELS_BY_DECK as $deck => $levels) {
            $tiles = $rng->shuffle($rooms[$deck]);
            if (count($tiles) < count($levels)) {
                throw new InvalidArgumentException("Room deck $deck has fewer tiles than levels.");
            }

            foreach ($levels as $index => $level) {
                $plan[$level] = ['room' => (string) $rng->pick(array_keys($tiles[$index])), 'mirror' => (bool) $rng->pick([false, true])];
            }
        }

        return $plan;
    }

    /**
     * @param array<string, list<array<string, array{name:string, map:list<string>}>>> $rooms
     * @return array{name:string, map:list<string>}
     */
    public static function room(array $rooms, string $roomKey): array
    {
        foreach ($rooms as $tiles) {
            foreach ($tiles as $faces) {
                if (isset($faces[$roomKey])) {
                    return $faces[$roomKey];
                }
            }
        }

        throw new InvalidArgumentException("Unknown room $roomKey.");
    }

    /**
     * @param list<string> $map
     * @return array<string, mixed>
     */
    public static function layout(array $map, bool $mirror, int $seed): array
    {
        $cells = array_map(static fn (string $row): array => explode(' ', $row), $map);
        if ($mirror) {
            $cells = array_map('array_reverse', $cells);
        }

        $layout = ['size' => count($cells) - 2, 'grid_size' => count($cells), 'seed' => $seed, 'terrain' => [], 'player_starts' => [], 'monster_starts' => []];
        $monsterStarts = [];
        foreach ($cells as $y => $row) {
            foreach ($row as $x => $symbol) {
                $cell = ['x' => $x, 'y' => $y];
                $terrain = self::TERRAIN_BY_SYMBOL[$symbol] ?? 'floor';
                $layout['terrain'][] = $cell + ['terrain' => $terrain];
                if ($terrain === 'entry' || $terrain === 'exit') {
                    $layout[$terrain] = $cell;
                } elseif ($symbol === 'H') {
                    $layout['player_starts'][] = $cell;
                } elseif ($symbol === 'K') {
                    $layout['boss_start'] = $cell;
                } elseif (isset(self::SLOT_BY_SYMBOL[$symbol])) {
                    $monsterStarts[self::SLOT_BY_SYMBOL[$symbol]] = ['label' => (string) self::SLOT_BY_SYMBOL[$symbol]] + $cell;
                }
            }
        }

        ksort($monsterStarts);
        $layout['monster_starts'] = array_values($monsterStarts);

        return $layout;
    }
}
