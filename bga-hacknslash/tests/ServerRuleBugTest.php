<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/GameHarness.php';

final class ServerRuleBugTest extends TestCase
{
    public function testHeroCannotMoveOntoTileWithMonster(): void
    {
        $game = GameHarness::start();
        $game->arena([
            'Hm.H',
        ]);
        $monsterTileId = $game->tileAt(1, 0);

        $this->expectException(BgaUserException::class);
        $game->actingAs(1001)->actMove($monsterTileId);
    }

    public function testHeroCannotMoveOntoTileWithAnotherHero(): void
    {
        $game = GameHarness::start();
        $game->arena([
            'HH.',
        ]);
        $heroTileId = $game->tileAt(1, 0);

        $this->expectException(BgaUserException::class);
        $game->actingAs(1001)->actMove($heroTileId);
    }

    public function testHeroCannotMoveOntoTileFromDifferentLevel(): void
    {
        $game = GameHarness::start();
        $game->arena([
            'H..H',
        ]);
        $game->DbQuery("INSERT INTO tile (tile_x, tile_y, tile_type, tile_state, tile_level) VALUES (0, 1, 'floor', 'revealed', " . ($game->level() + 1) . ")");
        $wrongLevelTileId = (int) $game->getUniqueValueFromDB('SELECT MAX(tile_id) FROM tile');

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
    public function testHeroKilledByThornsDuringTheirOwnCardEndsTheGame(): void
    {
        $game = GameHarness::start();
        $placed = $this->spikyArenaWithHeroAtOneHealth($game);

        $game->actingAs(1001)->actPlayCard($game->powerId(1001, 'strike'), ['target_entity_id' => $placed['monsters'][0]]);

        $this->assertSame('dead', $game->entity($placed['heroes'][1001])['state']);
        $this->assertSame('gameEnd', $game->stateName());
    }

    public function testLethalThornsCountAsDamageTaken(): void
    {
        $game = GameHarness::start();
        $placed = $this->spikyArenaWithHeroAtOneHealth($game);

        $game->actingAs(1001)->actPlayCard($game->powerId(1001, 'strike'), ['target_entity_id' => $placed['monsters'][0]]);

        $this->assertSame(1, $game->stats[1001]['damage_taken'] ?? 0);
    }

    public function testNonLethalThornsCountOnceAsDamageTaken(): void
    {
        $game = GameHarness::start();
        $placed = $game->arena(['Hm.', '...', '..H'], 5);
        $game->DbQuery("UPDATE global_var SET var_value = '[\"spiky\"]' WHERE var_name = 'level_monster_abilities'");

        $game->actingAs(1001)->actPlayCard($game->powerId(1001, 'strike'), ['target_entity_id' => $placed['monsters'][0]]);

        $this->assertSame(1, $game->stats[1001]['damage_taken'] ?? 0);
    }

    public function testKamikazeExplosionDuringACardPlayCountsAsDamageTaken(): void
    {
        $game = GameHarness::start();
        $placed = $game->arena(['Hm.', '...', '..H']);
        $game->DbQuery("UPDATE entity SET entity_type_arg = 4, entity_on_death = 'explode' WHERE entity_id = {$placed['monsters'][0]}");

        $game->actingAs(1001)->actPlayCard($game->powerId(1001, 'strike'), ['target_entity_id' => $placed['monsters'][0]]);

        $this->assertSame(2, $game->stats[1001]['damage_taken'] ?? 0);
    }

    private function spikyArenaWithHeroAtOneHealth(GameHarness $game): array
    {
        $placed = $game->arena(['Hm.', '...', '..H']);
        $game->DbQuery("UPDATE global_var SET var_value = '[\"spiky\"]' WHERE var_name = 'level_monster_abilities'");
        $game->DbQuery("UPDATE entity SET entity_health = 1 WHERE entity_id = {$placed['heroes'][1001]}");
        $game->DbQuery('UPDATE player SET player_health = 1 WHERE player_id = 1001');

        return $placed;
    }
}
