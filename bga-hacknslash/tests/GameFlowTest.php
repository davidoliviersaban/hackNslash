<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/GameHarness.php';

final class GameFlowTest extends TestCase
{
    private const P1 = 1001;
    private const P2 = 1002;

    private GameHarness $game;

    protected function setUp(): void
    {
        $this->game = GameHarness::start([self::P1, self::P2]);
    }

    public function testSetupStartsTheFirstTurnWithEveryPlayerActiveAndOneHeroEach(): void
    {
        $datas = $this->game->datas();

        $this->assertSame('playerTurn', $this->game->stateName());
        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
        $heroOwners = array_map(static fn (array $e): int => (int) $e['owner'], array_filter($datas['entities'], static fn (array $e): bool => $e['type'] === 'hero'));
        sort($heroOwners);
        $this->assertSame([self::P1, self::P2], $heroOwners);
        $this->assertNotEmpty(array_filter($datas['entities'], static fn (array $e): bool => $e['type'] === 'monster'));
        foreach ([self::P1, self::P2] as $playerId) {
            $powers = array_column(array_filter($datas['player_powers'], static fn (array $p): bool => (int) $p['player_id'] === $playerId), 'power_key');
            sort($powers);
            $this->assertSame(['attack', 'attack', 'strike'], $powers);
        }
    }

    public function testTurnTitleNamesOnlyPlayersStillChoosingAnAction(): void
    {
        $this->assertSame('Player1001, Player1002', $this->game->argPlayerTurn()['action_players']);
        $this->game->actingAs(self::P1)->actEndTurn();
        $this->assertSame('Player1002', $this->game->argPlayerTurn()['action_players']);
    }

    public function testFreeMoveStepsOneOrthogonalTileAndKeepsTheTurnOpen(): void
    {
        $placed = $this->game->arena(['H....', '.....', '....m', '.....', '...H.']);

        $this->game->actingAs(self::P1)->actMove($this->game->tileAt(1, 0));

        $this->assertSame((string) $this->game->tileAt(1, 0), $this->game->entity($placed['heroes'][self::P1])['tile_id']);
        $this->assertSame('0', $this->game->player(self::P1)['free_move_available']);
        $this->assertSame(['heroMoved'], $this->game->notificationTypes());
        $this->assertSame('playerTurn', $this->game->stateName());
        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
    }

    public function testFreeMoveRejectsDiagonalStepsAndWalls(): void
    {
        $this->game->arena(['H#...', '.....', '....m', '.....', '...H.']);
        $this->game->actingAs(self::P1);

        foreach ([[1, 1], [1, 0], [2, 0]] as [$x, $y]) {
            try {
                $this->game->actMove($this->game->tileAt($x, $y));
                $this->fail("Move to $x,$y was accepted");
            } catch (BgaUserException) {
            }
        }
        $this->assertSame('1', $this->game->player(self::P1)['free_move_available']);
        $this->assertSame([], $this->game->notificationTypes());
    }

    public function testAKillingBlowOnTheLastMonsterClearsTheLevelAndOffersRewards(): void
    {
        $placed = $this->game->arena(['.....', '.Hm..', '.....', '...H.', '.....']);
        $strike = $this->game->powerId(self::P1, 'strike');

        $this->game->actingAs(self::P1)->actPlayCard($strike, ['target_entity_id' => $placed['monsters'][0]]);

        $this->assertSame('dead', $this->game->entity($placed['monsters'][0])['state']);
        $this->assertSame(2, $this->game->powerCooldown($strike));
        $this->assertContains('levelCleared', $this->game->notificationTypes());
        $this->assertSame('upgradeReward', $this->game->stateName());
        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
    }

    public function testAWoundingBlowLeavesTheMonsterAliveAndSpendsTheWholeTurn(): void
    {
        $placed = $this->game->arena(['.....', '.Hm..', '.....', '...H.', '.....'], 5);

        $this->game->actingAs(self::P1)->actPlayCard($this->game->powerId(self::P1, 'strike'), ['target_entity_id' => $placed['monsters'][0]]);

        $monster = $this->game->entity($placed['monsters'][0]);
        $this->assertSame(['3', 'active'], [$monster['health'], $monster['state']]);
        $this->assertSame(['0', '0'], [$this->game->player(self::P1)['free_move_available'], $this->game->player(self::P1)['main_action_available']]);
        $this->assertSame('playerTurn', $this->game->stateName());
        $this->assertSame([self::P2], $this->game->activePlayers());
    }

    public function testAnOutOfRangeAttackIsRefusedWithoutSpendingTheAction(): void
    {
        $placed = $this->game->arena(['.....', '.H..m', '.....', '...H.', '.....']);
        $strike = $this->game->powerId(self::P1, 'strike');

        $this->expectException(BgaUserException::class);
        try {
            $this->game->actingAs(self::P1)->actPlayCard($strike, ['target_entity_id' => $placed['monsters'][0]]);
        } finally {
            $this->assertSame(0, $this->game->powerCooldown($strike));
            $this->assertSame('1', $this->game->player(self::P1)['main_action_available']);
            $this->assertSame('1', $this->game->entity($placed['monsters'][0])['health']);
        }
    }

    public function testAPlayerWhoEndedTheirTurnCannotActUntilTheNextRound(): void
    {
        $this->game->arena(['H....', '.....', '....m', '.....', '...H.']);
        $this->game->actingAs(self::P1)->actEndTurn();

        $this->assertSame([self::P2], $this->game->activePlayers());
        $this->expectException(feException::class);
        $this->game->actingAs(self::P1)->actMove($this->game->tileAt(1, 0));
    }

    public function testAnotherPlayersActionDoesNotReactivateAPlayerWhoEndedTheirTurn(): void
    {
        $this->game->arena(['H....', '.....', '....m', '.....', '...H.'], 3);
        $this->game->actingAs(self::P1)->actEndTurn();

        $this->game->actingAs(self::P2)->actMove($this->game->tileAt(3, 3));

        $this->assertSame([self::P2], $this->game->activePlayers());
    }

    public function testTheRoundRunsCooldownsTrapsAndMonstersOnceEveryPlayerHasEndedTheirTurn(): void
    {
        $this->game->arena(['H....', '.....', '....m', '.....', '...H.'], 3);
        $strike = $this->game->powerId(self::P1, 'strike');
        $this->game->DbQuery("UPDATE player_power SET power_cooldown = 2 WHERE player_power_id = $strike");

        $this->game->actingAs(self::P1)->actEndTurn();
        $this->game->actingAs(self::P2)->actEndTurn();

        $this->assertSame(['cooldown', 'activateTraps', 'activateMonsters', 'levelEndCheck', 'playerTurn'], array_slice($this->game->gamestate->history, -5));
        $this->assertSame(1, $this->game->powerCooldown($strike));
        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
        $this->assertSame(['1', '1'], [$this->game->player(self::P1)['free_move_available'], $this->game->player(self::P1)['main_action_available']]);
    }

    public function testSpikesWoundAHeroStandingOnThemAtRoundEnd(): void
    {
        $placed = $this->game->arena(['S....', '.....', '....m', '.....', '...H.'], 3);
        $healthBefore = (int) $this->game->entity($placed['heroes'][self::P1])['health'];

        $this->game->actingAs(self::P1)->actEndTurn();
        $this->game->actingAs(self::P2)->actEndTurn();

        $this->assertSame($healthBefore - 1, (int) $this->game->entity($placed['heroes'][self::P1])['health']);
        $this->assertSame($healthBefore - 1, (int) $this->game->player(self::P1)['health']);
    }

    public function testTheGameIsLostWhenAHeroDiesAtRoundEnd(): void
    {
        $placed = $this->game->arena(['S....', '.....', '....m', '.....', '...H.'], 3);
        $heroId = $placed['heroes'][self::P1];
        $this->game->DbQuery("UPDATE entity SET entity_health = 1 WHERE entity_id = $heroId");
        $this->game->DbQuery('UPDATE player SET player_health = 1 WHERE player_id = ' . self::P1);

        $this->game->actingAs(self::P1)->actEndTurn();
        $this->game->actingAs(self::P2)->actEndTurn();

        $this->assertSame('gameEnd', $this->game->stateName());
        $this->assertSame(['0', '0'], [$this->game->player(self::P1)['score'], $this->game->player(self::P2)['score']]);
    }

    public function testClearingTheBossLevelWinsTheGameForEveryPlayer(): void
    {
        $this->game->setLevel(HNS_BOSS_LEVEL);
        $placed = $this->game->arena(['.....', '.Hm..', '.....', '...H.', '.....']);

        $this->game->actingAs(self::P1)->actPlayCard($this->game->powerId(self::P1, 'strike'), ['target_entity_id' => $placed['monsters'][0]]);

        $this->assertSame('gameEnd', $this->game->stateName());
        $this->assertContains('gameWon', $this->game->notificationTypes());
        $this->assertGreaterThan(0, (int) $this->game->player(self::P1)['score']);
        $this->assertSame($this->game->player(self::P1)['score'], $this->game->player(self::P2)['score']);
    }

    public function testEveryPlayerGetsTheSameRewardOfferWithoutPowersAnyPlayerAlreadyHolds(): void
    {
        $this->game->givePowers(self::P1, [2 => 'alpha_1']);
        $this->game->givePowers(self::P2, [2 => 'beta_1']);
        $this->clearLevel();

        $offers = $this->game->datas()['reward_offers'];

        $this->assertSame($offers[self::P1], $offers[self::P2]);
        $this->assertNotEmpty($offers[self::P1]);
        $this->assertEmpty(array_intersect($offers[self::P1], ['alpha_1', 'beta_1']));
    }

    public function testTakingARewardRemovesItFromTheOtherPlayersOffer(): void
    {
        $this->clearLevel();
        $taken = $this->game->datas()['reward_offers'][self::P1][0];

        $this->game->actingAs(self::P1)->actChooseReward('replace', 2, $taken);

        $this->assertSame($taken, $this->game->getUniqueValueFromDB('SELECT power_key FROM player_power WHERE player_id = ' . self::P1 . ' AND power_slot = 2'));
        $this->assertNotContains($taken, $this->game->datas()['reward_offers'][self::P2] ?? []);
        $this->assertSame([self::P2], $this->game->activePlayers());
    }

    public function testTheNextLevelStartsOnceEveryPlayerHasChosenOrSkippedTheirReward(): void
    {
        $this->clearLevel();
        $level = $this->game->level();
        $offer = $this->game->datas()['reward_offers'][self::P1];
        $this->game->DbQuery('UPDATE player_power SET power_cooldown = 2 WHERE player_id = ' . self::P2);

        $this->game->actingAs(self::P1)->actChooseReward('replace', 2, $offer[0]);
        $this->game->actingAs(self::P2)->actSkipReward();

        $this->assertSame($level + 1, $this->game->level());
        $this->assertSame('playerTurn', $this->game->stateName());
        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
        $this->assertContains('levelStarted', $this->game->notificationTypes());
        $this->assertNotEmpty(array_filter($this->game->datas()['entities'], static fn (array $e): bool => $e['type'] === 'monster'));
        $this->assertSame([0], array_values(array_unique(array_map('intval', array_column($this->game->datas()['player_powers'], 'cooldown')))));
    }

    public function testAnUpgradeReplacesThePowerWithItsNextRank(): void
    {
        $this->game->givePowers(self::P1, [2 => 'alpha_1']);
        $this->game->DbQuery("DELETE FROM card WHERE card_location = 'deck'");
        $this->clearLevel();
        $upgrades = $this->game->datas()['reward_upgrades_by_player'][self::P1];
        $this->assertSame([['slot' => 2, 'from' => 'alpha_1', 'to' => 'alpha_2']], $upgrades);

        $this->game->actingAs(self::P1)->actChooseReward('upgrade', 2, 'alpha_2');

        $this->assertSame('alpha_2', $this->game->getUniqueValueFromDB('SELECT power_key FROM player_power WHERE player_id = ' . self::P1 . ' AND power_slot = 2'));
    }

    public function testARewardOutsideTheOfferIsRefused(): void
    {
        $this->clearLevel();
        $offer = $this->game->datas()['reward_offers'][self::P1];
        $notOffered = array_values(array_diff(['alpha_1', 'beta_1', 'gamma_1', 'delta_1'], $offer))[0];

        $this->expectException(BgaUserException::class);
        $this->game->actingAs(self::P1)->actChooseReward('replace', 2, $notOffered);
    }

    public function testAZombieInPlayerTurnEndsTheirTurnAndTheRoundGoesOn(): void
    {
        $this->game->arena(['H....', '.....', '....m', '.....', '...H.'], 3);
        $this->game->actingAs(self::P2)->actEndTurn();

        $this->game->zombieTurn($this->game->gamestate->state(), self::P1);

        $this->assertSame('playerTurn', $this->game->stateName());
        $this->assertContains('activateMonsters', $this->game->gamestate->history);
        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
    }

    public function testAZombieInRewardSkipsTheirRewardAndTheNextLevelStarts(): void
    {
        $this->clearLevel();
        $level = $this->game->level();
        $this->game->actingAs(self::P2)->actSkipReward();

        $this->game->zombieTurn($this->game->gamestate->state(), self::P1);

        $this->assertSame($level + 1, $this->game->level());
        $this->assertSame('playerTurn', $this->game->stateName());
    }

    public function testSkippingBothActionsEndsTheTurn(): void
    {
        $this->game->arena(['H....', '.....', '....m', '.....', '...H.'], 3);

        $this->game->actingAs(self::P1)->actSkipFreeMove();
        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
        $this->game->actingAs(self::P1)->actSkipMainAction();

        $this->assertSame([self::P2], $this->game->activePlayers());
    }

    public function testTheStandardDungeonBuildsEveryLevelFromItsPreDrawnRoom(): void
    {
        $this->assertSame(['1,2', '3,5', '5,2'], $this->pillarCells());
        $this->assertSame(['2,5', '4,5'], $this->heroCells());
        $this->assertMatchesRegularExpression('/^s[123][ab]$/', $this->game->datas()['room_name']);

        $this->clearLevel();
        $this->game->actingAs(self::P1)->actSkipReward();
        $this->game->actingAs(self::P2)->actSkipReward();

        $this->assertSame(4, $this->game->level());
        $this->assertSame(['1,2', '7,2'], $this->pillarCells());
        $this->assertSame(['3,7', '5,7'], $this->heroCells());
        $levelStarted = $this->game->notificationsOfType('levelStarted')[0]['args'];
        $this->assertMatchesRegularExpression('/^l[1-4][ab]$/', $levelStarted['room_name']);
        $this->assertSame($levelStarted['room_name'], $this->game->datas()['room_name']);
    }

    public function testASoloHeroStartsInFrontOfTheEntryDoor(): void
    {
        $this->game = GameHarness::start([self::P1], [102 => 3]);

        $this->assertSame(['4,7'], $this->heroCells());
    }

    public function testASoloHeroFallsBackToTheFirstHeroCellWhenTheDoorCellIsBlocked(): void
    {
        $this->game = GameHarness::start([self::P1]);

        $this->assertSame(['2,5'], $this->heroCells());
    }

    public function testLanguageIsSharedByBothPlayersAndIndependentOfExtensions(): void
    {
        $game = GameHarness::start([self::P1, self::P2], [103 => 2, 104 => 2]);
        foreach ([self::P1, self::P2] as $id) {
            $data = $game->actingAs($id)->datas();
            $this->assertSame('fr', $data['language']);
            $this->assertSame('Boule de feu', $data['translations']['Fireball']);
            $this->assertNotEmpty($data['shadow']);
        }
        $english = GameHarness::start([self::P1], [104 => 1])->datas();
        $this->assertSame('en', $english['language']);
        $this->assertSame([], $english['translations']);
    }

    public function testTheRandomDungeonKeepsGeneratingItsRooms(): void
    {
        $this->game = GameHarness::start([self::P1, self::P2], [102 => HNS_DUNGEON_RANDOM]);

        $this->assertNotSame(['1,2', '3,5', '5,2'], $this->pillarCells());
        $this->assertNull($this->game->datas()['room_name']);
    }

    public function testTheStandardBossRoomPlacesTheBossOnItsThrone(): void
    {
        $this->game = GameHarness::start([self::P1, self::P2], [102 => 3]);

        $boss = array_values(array_filter($this->game->datas()['entities'], static fn (array $e): bool => $e['type'] === 'boss'))[0];
        $this->assertSame((string) $this->game->tileAt(4, 2), (string) $boss['tile_id']);
    }

    /** @return list<string> */
    private function pillarCells(): array
    {
        $cells = array_map(static fn (array $tile): string => "{$tile['x']},{$tile['y']}", array_filter($this->game->datas()['tiles'], static fn (array $tile): bool => $tile['type'] === 'pillar'));
        sort($cells);

        return array_values($cells);
    }

    /** @return list<string> */
    private function heroCells(): array
    {
        $tiles = $this->game->datas()['tiles'];
        $cells = [];
        foreach ($this->game->datas()['entities'] as $entity) {
            if ($entity['type'] === 'hero') {
                $tile = $tiles[$entity['tile_id']];
                $cells[] = "{$tile['x']},{$tile['y']}";
            }
        }
        sort($cells);

        return $cells;
    }

    public function testNormalMoveDoesNotMakeProjectionFree(): void
    {
        include dirname(__DIR__) . '/modules/material/bonus_cards.inc.php';
        foreach (['grab_1', 'grab_2', 'grab_3'] as $key) {
            $game = GameHarness::start([self::P1, self::P2]);
            $game->bonus_cards[$key] = $bonus_cards[$key];
            $game->givePowers(self::P1, [2 => $key]);
            $placed = $game->arena(['H.m..', '.....', '.....', '...H.', '.....'], 5);

            $game->actingAs(self::P1)->actMove($game->tileAt(1, 0));
            $game->actPlayCard($game->powerId(self::P1, $key), ['target_entity_id' => $placed['monsters'][0]]);

            $this->assertSame('0', $game->player(self::P1)['action_points'], $key);
        }
    }

    public function testJumpMakesProjectionFree(): void
    {
        include dirname(__DIR__) . '/modules/material/bonus_cards.inc.php';
        $this->game->bonus_cards += $bonus_cards;
        $this->game->givePowers(self::P1, [2 => 'grab_1', 3 => 'jump_1']);
        $this->game->arena(['H.m..', '.....', '.....', '...H.', '.....'], 5);

        $this->game->actingAs(self::P1)->actPlayCard($this->game->powerId(self::P1, 'jump_1'), ['target_tile_id' => $this->game->tileAt(1, 0)]);

        $this->assertSame([self::P1, self::P2], $this->game->activePlayers());
    }

    public function testDashMakesEveryRankOfProjectionFreeWithoutRemainingActionPoints(): void
    {
        include dirname(__DIR__) . '/modules/material/bonus_cards.inc.php';
        foreach (['grab_1', 'grab_2', 'grab_3'] as $key) {
            $game = GameHarness::start([self::P1, self::P2]);
            $game->bonus_cards[$key] = $bonus_cards[$key];
            $game->bonus_cards['dash_1'] = $bonus_cards['dash_1'];
            $game->givePowers(self::P1, [2 => $key, 3 => 'dash_1']);
            $placed = $game->arena(['H.m..', '.....', '.....', '...H.', '.....'], 5);

            $game->actingAs(self::P1)->actPlayCard($game->powerId(self::P1, 'dash_1'), ['target_tile_id' => $game->tileAt(1, 0)]);
            $this->assertSame('0', $game->player(self::P1)['action_points']);
            $game->actPlayCard($game->powerId(self::P1, $key), ['target_entity_id' => $placed['monsters'][0]]);

            $this->assertNotSame((string) $game->tileAt(2, 0), $game->entity($placed['monsters'][0])['tile_id'], $key);
        }
    }

    public function testAPartnersMoveDoesNotMakeYourAfterMoveCardFree(): void
    {
        $placed = $this->giveBothPlayersAnAfterMoveJab();

        $this->game->actingAs(self::P1)->actMove($this->game->tileAt(1, 0));
        $this->game->actingAs(self::P2)->actPlayCard($this->game->powerId(self::P2, 'after_move_jab'), ['target_entity_id' => $placed['monsters'][1]]);

        $this->assertSame([self::P1], $this->game->activePlayers());
    }

    public function testAPartnersCardKeepsTheFreeActionYourMoveOpened(): void
    {
        $placed = $this->giveBothPlayersAnAfterMoveJab();

        $this->game->actingAs(self::P1)->actMove($this->game->tileAt(1, 0));
        $this->game->actingAs(self::P2)->actPlayCard($this->game->powerId(self::P2, 'strike'), ['target_entity_id' => $placed['monsters'][1]]);
        $this->game->actingAs(self::P1)->actPlayCard($this->game->powerId(self::P1, 'after_move_jab'), ['target_entity_id' => $placed['monsters'][0]]);

        $this->assertSame([self::P1], $this->game->activePlayers());
        $this->assertSame('1', $this->game->player(self::P1)['action_points']);
    }

    public function testReinforcingThePartnerMakesTheirNextCardFree(): void
    {
        $placed = $this->giveBothPlayersAnAfterMoveJab();
        $this->game->bonus_cards['reinforce_ally'] = ['effect' => 'reinforce', 'range' => [0, 3], 'range_metric' => 'chebyshev'] + $this->game->bonus_cards['attack'];
        $this->game->givePowers(self::P1, [3 => 'reinforce_ally']);

        $this->game->actingAs(self::P1)->actPlayCard($this->game->powerId(self::P1, 'reinforce_ally'), ['target_entity_id' => $placed['heroes'][self::P2]]);
        $this->game->actingAs(self::P2)->actPlayCard($this->game->powerId(self::P2, 'strike'), ['target_entity_id' => $placed['monsters'][1]]);

        $this->assertSame([self::P2], $this->game->activePlayers());
        $this->assertSame('1', $this->game->player(self::P2)['action_points']);
    }

    public function testGameDatasTellEachPlayerWhetherAFreeActionIsWaiting(): void
    {
        $placed = $this->giveBothPlayersAnAfterMoveJab();
        $this->game->bonus_cards['reinforce_ally'] = ['effect' => 'reinforce', 'range' => [0, 3], 'range_metric' => 'chebyshev'] + $this->game->bonus_cards['attack'];
        $this->game->givePowers(self::P1, [3 => 'reinforce_ally']);

        $this->game->actingAs(self::P1)->actPlayCard($this->game->powerId(self::P1, 'reinforce_ally'), ['target_entity_id' => $placed['heroes'][self::P2]]);

        $players = $this->game->datas()['players'];
        $this->assertSame(0, $players[self::P1]['free_action_available']);
        $this->assertSame(1, $players[self::P2]['free_action_available']);
    }

    private function giveBothPlayersAnAfterMoveJab(): array
    {
        $this->game->bonus_cards['after_move_jab'] = ['free_triggers' => ['afterMove']] + $this->game->bonus_cards['attack'];
        $this->game->givePowers(self::P1, [2 => 'after_move_jab']);
        $this->game->givePowers(self::P2, [2 => 'after_move_jab']);

        return $this->game->arena(['.....', '.Hm..', '...m.', '...H.', '.....'], 5);
    }

    private function clearLevel(): void
    {
        $placed = $this->game->arena(['.....', '.Hm..', '.....', '...H.', '.....']);
        $this->game->actingAs(self::P1)->actPlayCard($this->game->powerId(self::P1, 'strike'), ['target_entity_id' => $placed['monsters'][0]]);
        $this->assertSame('upgradeReward', $this->game->stateName());
    }
}
