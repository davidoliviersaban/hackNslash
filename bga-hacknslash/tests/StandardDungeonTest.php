<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/modules/HNS_SeededRandom.php';
require_once dirname(__DIR__) . '/modules/HNS_StandardDungeon.php';

final class StandardDungeonTest extends TestCase
{
    private const MAP = [
        '# # # X # # #',
        '# a A . B b #',
        '# o ^ . _ . #',
        '# . . . . . #',
        '# c . C K d #',
        '# . H . H . #',
        '# # # E # # #',
    ];

    public function testLayoutReadsTerrainStartsAndSlotsFromTheMap(): void
    {
        $layout = HNS_StandardDungeon::layout(self::MAP, false, 42);

        $this->assertSame(5, $layout['size']);
        $this->assertSame(7, $layout['grid_size']);
        $this->assertSame(['x' => 3, 'y' => 6], $layout['entry']);
        $this->assertSame(['x' => 3, 'y' => 0], $layout['exit']);
        $this->assertSame([['x' => 2, 'y' => 5], ['x' => 4, 'y' => 5]], $layout['player_starts']);
        $this->assertSame(['x' => 4, 'y' => 4], $layout['boss_start']);
        $this->assertSame(
            [['1', 1, 1], ['2', 2, 1], ['3', 5, 1], ['4', 4, 1], ['5', 1, 4], ['6', 3, 4], ['7', 5, 4]],
            array_map(static fn (array $start): array => [$start['label'], $start['x'], $start['y']], $layout['monster_starts']),
        );
        $this->assertSame(['pillar', 'spikes', 'floor', 'hole', 'floor'], $this->terrainRow($layout, 2));
        $this->assertSame(['floor', 'floor', 'floor', 'floor', 'floor'], $this->terrainRow($layout, 4));
    }

    public function testMirroredLayoutSwapsLeftAndRight(): void
    {
        $layout = HNS_StandardDungeon::layout(self::MAP, true, 42);

        $this->assertSame(['floor', 'hole', 'floor', 'spikes', 'pillar'], $this->terrainRow($layout, 2));
        $this->assertSame(['x' => 1, 'y' => 1], array_intersect_key($layout['monster_starts'][2], ['x' => 0, 'y' => 0]));
        $this->assertSame(['x' => 2, 'y' => 4], $layout['boss_start']);
    }

    public function testPlanGivesEachLevelOneSideOfADistinctTileFromItsDeck(): void
    {
        $rooms = require __DIR__ . '/fixtures/rooms.php';

        foreach ([1, 2, 3, 99, 12345] as $seed) {
            $plan = HNS_StandardDungeon::drawPlan($rooms, $seed);

            $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8], array_keys($plan));
            $tiles = array_map(static fn (array $level): string => substr($level['room'], 0, 2), $plan);
            $this->assertSame(['s'], array_unique(array_map(static fn (string $tile): string => $tile[0], array_slice($tiles, 0, 3))));
            $this->assertSame(['l'], array_unique(array_map(static fn (string $tile): string => $tile[0], array_slice($tiles, 3, 4))));
            $this->assertSame('b1', $tiles[8]);
            $this->assertCount(8, array_unique($tiles), "seed $seed reuses a tile");
        }
        $this->assertSame(HNS_StandardDungeon::drawPlan($rooms, 7), HNS_StandardDungeon::drawPlan($rooms, 7));
    }

    public function testPlanUsesBothSidesAndBothOrientationsAcrossSeeds(): void
    {
        $rooms = require __DIR__ . '/fixtures/rooms.php';
        $sides = [];
        $mirrors = [];
        for ($seed = 1; $seed <= 50; $seed++) {
            foreach (HNS_StandardDungeon::drawPlan($rooms, $seed) as $level) {
                $sides[substr($level['room'], -1)] = true;
                $mirrors[(int) $level['mirror']] = true;
            }
        }

        $this->assertSame(['a', 'b'], $this->sortedKeys($sides));
        $this->assertSame([0, 1], $this->sortedKeys($mirrors));
    }

    /** @return list<string> */
    private function terrainRow(array $layout, int $y): array
    {
        $row = array_filter($layout['terrain'], static fn (array $cell): bool => $cell['y'] === $y && $cell['x'] >= 1 && $cell['x'] <= 5);
        usort($row, static fn (array $left, array $right): int => $left['x'] <=> $right['x']);

        return array_column($row, 'terrain');
    }

    private function sortedKeys(array $set): array
    {
        $keys = array_keys($set);
        sort($keys);

        return $keys;
    }
}
