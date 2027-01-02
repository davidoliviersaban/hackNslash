<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/GameHarness.php';

final class ServerRuleBugTest extends TestCase
{
    public function testHeroCannotMoveOntoTileWithMonster(): void
    {
        $game = GameHarness::start();
        $arena = $game->arena([
            'H.mH',
        ]);
        $heroId = $arena['heroes'][1001];
        $monsterTileId = $game->tileAt(2, 0);

        $this->expectException(BgaUserException::class);
        $game->actingAs(1001)->actMove($monsterTileId);
    }

    public function testHeroCannotMoveOntoTileWithAnotherHero(): void
    {
        $game = GameHarness::start();
        $arena = $game->arena([
            'HH.',
        ]);
        $heroTileId = $game->tileAt(1, 0);

        $this->expectException(BgaUserException::class);
        $game->actingAs(1001)->actMove($heroTileId);
    }

    public function testHeroCannotMoveOntoTileFromDifferentLevel(): void
    {
        $game = GameHarness::start();
        $arena = $game->arena([
            'H..H',
        ]);
        $currentLevel = $game->level();
        $game->actingAs(1001)->DbQuery("INSERT INTO tile (tile_x, tile_y, tile_type, tile_state, tile_level) VALUES (10, 10, 'floor', 'revealed', " . ($currentLevel + 1) . ")");
        $wrongLevelTileId = (int) $game->getUniqueValueFromDB("SELECT tile_id FROM tile WHERE tile_x = 10 AND tile_y = 10");

        $this->expectException(BgaUserException::class);
        $game->actingAs(1001)->actMove($wrongLevelTileId);
    }

    public function testArgPlayerTurnReturnsPerPlayerActionFlags(): void
    {
        $game = GameHarness::start();
        $game->arena([
            'HH..',
        ]);
        $game->DbQuery("UPDATE player SET player_free_move_available = 0, player_action_points = 0, player_main_action_available = 0 WHERE player_id = 1001");
        $game->DbQuery("UPDATE player SET player_free_move_available = 1, player_action_points = 1, player_main_action_available = 1 WHERE player_id = 1002");

        $args = $game->argPlayerTurn();

        $this->assertIsArray($args['action_points']);
        $this->assertSame(0, $args['action_points'][1001]);
        $this->assertSame(1, $args['action_points'][1002]);
        $this->assertIsArray($args['free_move_available']);
        $this->assertSame(0, $args['free_move_available'][1001]);
        $this->assertSame(1, $args['free_move_available'][1002]);
        $this->assertIsArray($args['main_action_available']);
        $this->assertSame(0, $args['main_action_available'][1001]);
        $this->assertSame(1, $args['main_action_available'][1002]);
    }

    public function testWinStreakStatIsRemoved(): void
    {
        $game = GameHarness::start();

        $result = $game->getCollectionFromDB("SELECT name FROM sqlite_master WHERE type='table' AND name LIKE '%win_streak%'");

        $this->assertEmpty($result, 'win_streak table should not exist');
    }
}
