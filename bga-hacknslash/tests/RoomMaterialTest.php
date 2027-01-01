<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/modules/HNS_SeededRandom.php';
require_once dirname(__DIR__) . '/modules/HNS_StandardDungeon.php';

final class RoomMaterialTest extends TestCase
{
    private const GRID_SIZE_BY_DECK = ['dungeon_5' => 7, 'dungeon_7' => 9, 'boss' => 9];

    public function testEveryDeckHoldsDoubleSidedTilesForAllItsLevels(): void
    {
        $rooms = $this->rooms();
        $this->assertSame(array_keys(HNS_StandardDungeon::LEVELS_BY_DECK), array_keys($rooms));
        $keys = [];
        foreach ($rooms as $deck => $tiles) {
            $this->assertGreaterThanOrEqual(count(HNS_StandardDungeon::LEVELS_BY_DECK[$deck]), count($tiles), $deck);
            foreach ($tiles as $faces) {
                $this->assertCount(2, $faces, $deck);
                array_push($keys, ...array_keys($faces));
            }
        }
        $this->assertSame($keys, array_values(array_unique($keys)));
    }

    public function testEveryRoomIsAClosedSquareWithItsStartsAndSlots(): void
    {
        foreach ($this->faces() as [$deck, $key, $map]) {
            $cells = array_map(static fn (string $row): array => explode(' ', $row), $map);
            $size = self::GRID_SIZE_BY_DECK[$deck];
            $this->assertSame(array_fill(0, $size, $size), array_map('count', $cells), $key);
            $layout = HNS_StandardDungeon::layout($map, false, 1);
            $this->assertSame(0, $layout['exit']['y'], $key);
            $this->assertSame($size - 1, $layout['entry']['y'], $key);
            foreach ($layout['terrain'] as $cell) {
                if (in_array($cell['x'], [0, $size - 1], true) || in_array($cell['y'], [0, $size - 1], true)) {
                    $this->assertContains($cell['terrain'], ['wall', 'entry', 'exit'], "$key border at {$cell['x']},{$cell['y']}");
                } else {
                    $this->assertNotSame('wall', $cell['terrain'], "$key interior at {$cell['x']},{$cell['y']}");
                }
            }

            $anchor = ['x' => $layout['entry']['x'], 'y' => $size - 2];
            $this->assertSame('.', $cells[$anchor['y']][$anchor['x']], "$key solo start");
            $this->assertContains($cells[1][$layout['exit']['x']], ['.', 'a', 'b', 'c', 'd', 'A', 'B', 'C'], "$key exit approach");
            $this->assertSame([['x' => $anchor['x'] - 1, 'y' => $anchor['y']], ['x' => $anchor['x'] + 1, 'y' => $anchor['y']]], $layout['player_starts'], "$key heroes must stand where HNS_Setup places them, beside the entry");

            if ($deck === 'boss') {
                $this->assertArrayHasKey('boss_start', $layout, $key);
                $this->assertSame([], $layout['monster_starts'], $key);
            } else {
                $this->assertArrayNotHasKey('boss_start', $layout, $key);
                $this->assertSame(['1', '2', '3', '4', '5', '6', '7'], array_column($layout['monster_starts'], 'label'), $key);
            }
            $this->assertSame([], $this->unreachableCells($layout), "$key has cells the heroes cannot walk to");
        }
    }

    private function rooms(): array
    {
        return require dirname(__DIR__) . '/modules/material/rooms.inc.php';
    }

    /** @return list<array{0:string, 1:string, 2:list<string>}> */
    private function faces(): array
    {
        $faces = [];
        foreach ($this->rooms() as $deck => $tiles) {
            foreach ($tiles as $tileFaces) {
                foreach ($tileFaces as $key => $face) {
                    $faces[] = [$deck, $key, $face['map']];
                }
            }
        }

        return $faces;
    }

    /** @return list<string> */
    private function unreachableCells(array $layout): array
    {
        $walkable = [];
        foreach ($layout['terrain'] as $cell) {
            if (in_array($cell['terrain'], ['floor', 'spikes'], true)) {
                $walkable["{$cell['x']},{$cell['y']}"] = true;
            }
        }
        $start = $layout['player_starts'][0];
        $queue = ["{$start['x']},{$start['y']}"];
        $seen = [$queue[0] => true];
        while ($queue !== []) {
            [$x, $y] = array_map('intval', explode(',', array_shift($queue)));
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                $next = ($x + $dx) . ',' . ($y + $dy);
                if (isset($walkable[$next]) && !isset($seen[$next])) {
                    $seen[$next] = true;
                    $queue[] = $next;
                }
            }
        }

        return array_keys(array_diff_key($walkable, $seen));
    }
}
