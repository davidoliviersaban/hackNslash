<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/modules/HNS_BoardRules.php';
require_once dirname(__DIR__) . '/modules/HNS_FreeActionEngine.php';
require_once dirname(__DIR__) . '/modules/HNS_SeededRandom.php';
require_once dirname(__DIR__) . '/modules/HNS_MonsterAi.php';
require_once dirname(__DIR__) . '/modules/HNS_BossEngine.php';
require_once dirname(__DIR__) . '/modules/HNS_GameEngine.php';
require_once dirname(__DIR__) . '/modules/HNS_PowerResolver.php';

final class PowerResolverTest extends TestCase
{
    private array $powers;
    private array $state;

    protected function setUp(): void
    {
        $this->powers = [
            'melee_chebyshev_1dmg' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 1,
                'range' => [0, 1],
                'range_metric' => 'chebyshev',
            ],
            'melee_ortho_2dmg' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 2,
                'range' => [0, 1],
                'range_metric' => 'orthogonal',
            ],
            'melee_ortho_3dmg_push2' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 3,
                'range' => [0, 1],
                'range_metric' => 'orthogonal',
                'push_distance' => 2,
            ],
            'melee_chebyshev_1dmg_2hits' => [
                'effect' => 'attack',
                'targets' => 2,
                'damage' => 1,
                'range' => [0, 1],
                'range_metric' => 'chebyshev',
            ],
            'melee_chebyshev_1dmg_3hits' => [
                'effect' => 'attack',
                'targets' => 3,
                'damage' => 1,
                'range' => [0, 1],
                'range_metric' => 'chebyshev',
            ],
            'ranged_chebyshev_r2to3_2hits' => [
                'effect' => 'attack',
                'targets' => 2,
                'damage' => 1,
                'range' => [2, 3],
                'range_metric' => 'chebyshev',
            ],
            'ranged_chebyshev_r2to3_3hits' => [
                'effect' => 'attack',
                'targets' => 3,
                'damage' => 1,
                'range' => [2, 3],
                'range_metric' => 'chebyshev',
            ],
            'ranged_chebyshev_r1to2_push1' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 1,
                'range' => [1, 2],
                'range_metric' => 'chebyshev',
                'push_distance' => 1,
            ],
            'ranged_chebyshev_r1to2_4dmg_push2' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 4,
                'range' => [1, 2],
                'range_metric' => 'chebyshev',
                'push_distance' => 2,
            ],
            'drain_ortho_ignore_shield' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 1,
                'range' => [0, 1],
                'range_metric' => 'orthogonal',
                'ignores_shield' => true,
                'heal_on_damage' => 1,
            ],
            'drain_chebyshev_ignore_shield' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 1,
                'range' => [0, 1],
                'range_metric' => 'chebyshev',
                'ignores_shield' => true,
                'heal_on_damage' => 1,
            ],
            'drain_ortho_3dmg_ignore_shield' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 3,
                'range' => [0, 1],
                'range_metric' => 'orthogonal',
                'ignores_shield' => true,
                'heal_on_damage' => 1,
            ],
            'dash_ortho_d1to2' => [
                'effect' => 'dash',
                'distance' => [1, 2],
                'range_metric' => 'orthogonal',
                'free_triggers' => ['afterCardPlayed'],
            ],
            'dash_attack_ortho_d1to2_2dmg' => [
                'effect' => 'dash_attack',
                'targets' => 1,
                'damage' => 2,
                'range' => [1, 2],
                'range_metric' => 'orthogonal',
            ],
            'dash_attack_ortho_d1to2_2dmg_2plays' => [
                'effect' => 'dash_attack',
                'targets' => 1,
                'plays' => 2,
                'damage' => 2,
                'range' => [1, 2],
                'range_metric' => 'orthogonal',
                'free_triggers' => ['afterDashAttack'],
            ],
            'dash_attack_ortho_d1to2_2dmg_3plays' => [
                'effect' => 'dash_attack',
                'targets' => 1,
                'plays' => 3,
                'damage' => 2,
                'range' => [1, 2],
                'range_metric' => 'orthogonal',
                'free_triggers' => ['afterDashAttack'],
            ],
            'area_around_self_ortho_2dmg' => [
                'effect' => 'move_area_attack',
                'damage' => 2,
                'distance' => [0, 0],
                'range_metric' => 'orthogonal',
                'area' => [0, 1],
                'area_metric' => 'orthogonal',
                'free_triggers' => ['afterMove'],
            ],
            'area_around_self_ortho_1dmg' => [
                'effect' => 'move_area_attack',
                'damage' => 1,
                'distance' => [0, 0],
                'range_metric' => 'orthogonal',
                'area' => [0, 1],
                'area_metric' => 'orthogonal',
                'free_triggers' => ['afterMove'],
            ],
            'move_then_area_ortho_d1_2dmg' => [
                'effect' => 'move_area_attack',
                'damage' => 2,
                'distance' => [0, 1],
                'range_metric' => 'orthogonal',
                'area' => [0, 1],
                'area_metric' => 'orthogonal',
                'free_triggers' => ['afterMove'],
            ],
            'move_then_area_chebyshev_d1_1dmg' => [
                'effect' => 'move_area_attack',
                'damage' => 1,
                'distance' => [0, 1],
                'range_metric' => 'chebyshev',
                'area' => [0, 1],
                'area_metric' => 'chebyshev',
                'free_triggers' => ['afterMove'],
            ],
            'dash_attack_ortho_d1to2_1dmg' => [
                'effect' => 'dash_attack',
                'targets' => 1,
                'damage' => 1,
                'range' => [1, 2],
                'range_metric' => 'orthogonal',
            ],
            'dash_attack_ortho_d1to2_1dmg_2plays' => [
                'effect' => 'dash_attack',
                'targets' => 1,
                'plays' => 2,
                'damage' => 1,
                'range' => [1, 2],
                'range_metric' => 'orthogonal',
                'free_triggers' => ['afterDashAttack'],
            ],
            'pull_ortho_a1' => [
                'effect' => 'pull',
                'range' => [0, 2],
                'range_metric' => 'chebyshev',
                'area' => [0, 1],
                'area_metric' => 'orthogonal',
                'pull_distance' => 1,
            ],
            'pull_chebyshev_a1' => [
                'effect' => 'pull',
                'range' => [0, 2],
                'range_metric' => 'chebyshev',
                'area' => [0, 1],
                'area_metric' => 'chebyshev',
                'pull_distance' => 1,
            ],
            'area_attack_ortho_r1to2_a2_ignore_shield' => [
                'effect' => 'area_attack',
                'damage' => 2,
                'range' => [1, 2],
                'range_metric' => 'chebyshev',
                'area' => [0, 2],
                'area_metric' => 'orthogonal',
                'ignores_shield' => true,
            ],
            'area_attack_ortho_r1to2_a0_ignore_shield' => [
                'effect' => 'area_attack',
                'damage' => 2,
                'range' => [1, 2],
                'range_metric' => 'chebyshev',
                'area' => [0, 0],
                'area_metric' => 'orthogonal',
                'ignores_shield' => true,
            ],
            'heal_chebyshev_r2_h3' => [
                'effect' => 'heal',
                'heal' => 3,
                'range' => [0, 2],
                'range_metric' => 'chebyshev',
            ],
            'push_ortho_3tiles' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 0,
                'range' => [0, 1],
                'range_metric' => 'orthogonal',
                'push_distance' => 3,
            ],
            'push_chebyshev_3tiles' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 0,
                'range' => [0, 1],
                'range_metric' => 'chebyshev',
                'push_distance' => 3,
            ],
            'push_chebyshev_3tiles_1dmg' => [
                'effect' => 'attack',
                'targets' => 1,
                'damage' => 1,
                'range' => [0, 1],
                'range_metric' => 'chebyshev',
                'push_distance' => 3,
            ],
            'jump_chebyshev_d1to2' => [
                'effect' => 'jump',
                'distance' => [1, 2],
                'range_metric' => 'chebyshev',
                'damage' => 0,
                'push_distance' => 0,
                'free_triggers' => ['afterMove'],
            ],
            'jump_chebyshev_d1to2_push1' => [
                'effect' => 'jump',
                'distance' => [1, 2],
                'range_metric' => 'chebyshev',
                'damage' => 0,
                'push_distance' => 1,
                'free_triggers' => ['afterMove'],
            ],
            'jump_chebyshev_d1to2_push1_1dmg' => [
                'effect' => 'jump',
                'distance' => [1, 2],
                'range_metric' => 'chebyshev',
                'damage' => 1,
                'push_distance' => 1,
                'free_triggers' => ['afterMove'],
            ],
            'reinforce_chebyshev_r1' => [
                'effect' => 'reinforce',
                'range' => [0, 1],
                'range_metric' => 'chebyshev',
            ],
            'reinforce_chebyshev_r3' => [
                'effect' => 'reinforce',
                'range' => [0, 3],
                'range_metric' => 'chebyshev',
            ],
        ];
        $this->state = [
            'tiles' => [
                1 => ['id' => 1, 'x' => 0, 'y' => 0, 'type' => 'floor'],
                2 => ['id' => 2, 'x' => 1, 'y' => 0, 'type' => 'floor'],
                3 => ['id' => 3, 'x' => 2, 'y' => 0, 'type' => 'floor'],
                4 => ['id' => 4, 'x' => 1, 'y' => 1, 'type' => 'floor'],
                5 => ['id' => 5, 'x' => 2, 'y' => 2, 'type' => 'floor'],
                6 => ['id' => 6, 'x' => 0, 'y' => 2, 'type' => 'floor'],
                7 => ['id' => 7, 'x' => 2, 'y' => 1, 'type' => 'floor'],
                8 => ['id' => 8, 'x' => 0, 'y' => 1, 'type' => 'floor'],
                9 => ['id' => 9, 'x' => 0, 'y' => 2, 'type' => 'wall'],
            ],
            'entities' => [
                10 => ['id' => 10, 'type' => 'hero', 'owner' => 1, 'tile_id' => 1, 'health' => 10, 'state' => 'active'],
                20 => ['id' => 20, 'type' => 'monster', 'tile_id' => 2, 'health' => 2, 'state' => 'active'],
                21 => ['id' => 21, 'type' => 'monster', 'tile_id' => 3, 'health' => 1, 'state' => 'active'],
                22 => ['id' => 22, 'type' => 'monster', 'tile_id' => 4, 'health' => 3, 'state' => 'active'],
                23 => ['id' => 23, 'type' => 'monster', 'tile_id' => 7, 'health' => 3, 'state' => 'active'],
            ],
        ];
    }

    public function testAttackDamagesMonsterInRangeAndEmitsCardPlayedEvent(): void
    {
        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 20], $this->state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][20]['health']);
        $this->assertSame('active', $result['state']['entities'][20]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 20, 'damage' => 1, 'target_health' => 1],
        ], $result['events']);
    }

    public function testOrthogonalMeleeCanTargetMonsterByTileIdFromBoardClick(): void
    {
        $result = HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_tile_id' => 2, 'selected_tile_id' => 2], $this->state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_2dmg'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
        ], $result['events']);
    }

    public function testOrthogonalMeleeOverkillDoesNotSpillOverStackedGoblinsOnSameTile(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_tile_id' => 2, 'selected_tile_id' => 2], $state, $this->powers);

        $this->assertSame('dead', $result['state']['entities'][30]['state']);
        $this->assertSame('active', $result['state']['entities'][31]['state']);
        $this->assertSame(1, $result['state']['entities'][31]['health']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_2dmg'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 30],
        ], $result['events']);
    }

    public function testAnyAttackOverkillDoesNotSpillOverStackedMonsters(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];
        $powers = $this->powers;
        $powers['melee_chebyshev_1dmg']['damage'] = 2;

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 30], $state, $powers);

        $this->assertSame('dead', $result['state']['entities'][30]['state']);
        $this->assertSame('active', $result['state']['entities'][31]['state']);
        $this->assertSame(1, $result['state']['entities'][31]['health']);
    }

    public function testAttackKillsMonsterAndEmitsKillEvent(): void
    {
        $state = $this->state;
        $state['entities'][20]['health'] = 1;

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
        ], $result['events']);
    }

    public function testAttackCannotTargetAlliedHero(): void
    {
        $state = $this->state;
        $state['entities'][11] = ['id' => 11, 'type' => 'hero', 'owner' => 2, 'tile_id' => 2, 'health' => 10, 'state' => 'active'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot target an allied hero with melee_chebyshev_1dmg.');

        HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 11], $state, $this->powers);
    }

    public function testAttackCanHitAdjacentDiagonalTarget(): void
    {
        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 22], $this->state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][22]['health']);
    }

    public function testMultiHitMeleeHitsTwoAdjacentTargetsIncludingDiagonal(): void
    {
        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg_2hits', 10, ['target_entity_ids' => [20, 22]], $this->state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][20]['health']);
        $this->assertSame(2, $result['state']['entities'][22]['health']);
    }

    public function testMultiHitMeleeCanHitTheSameTargetMultipleTimes(): void
    {
        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg_3hits', 10, ['target_entity_ids' => [20, 20, 20]], $this->state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg_3hits'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 20, 'damage' => 1, 'target_health' => 1],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
        ], $result['events']);
    }

    public function testMultiHitMeleeCannotHitMoreTargetsThanAllowed(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Too many targets for melee_chebyshev_1dmg_2hits.');

        HNS_PowerResolver::resolve('melee_chebyshev_1dmg_2hits', 10, ['target_entity_ids' => [20, 22, 23]], $this->state, $this->powers);
    }

    public function testMultiHitRangedHitsThreeTargetsAtChebyshevRange(): void
    {
        $state = $this->state;
        unset($state['entities'][20]);
        $state['entities'][24] = ['id' => 24, 'type' => 'monster', 'tile_id' => 5, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('ranged_chebyshev_r2to3_3hits', 10, ['target_entity_ids' => [21, 23, 24]], $state, $this->powers);

        $this->assertSame('dead', $result['state']['entities'][21]['state']);
        $this->assertSame(2, $result['state']['entities'][23]['health']);
        $this->assertSame(1, $result['state']['entities'][24]['health']);
    }

    public function testMultiHitRangedCanHitTheSameTargetMultipleTimes(): void
    {
        $state = $this->state;
        $state['entities'][23]['health'] = 3;

        $result = HNS_PowerResolver::resolve('ranged_chebyshev_r2to3_3hits', 10, ['target_entity_ids' => [23, 23, 23]], $state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][23]['health']);
        $this->assertSame('dead', $result['state']['entities'][23]['state']);
    }

    public function testMultiHitRangedDoesNotIgnoreShield(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][22]);
        $state['entities'][21]['has_shield'] = true;
        $state['entities'][21]['shield_broken'] = false;
        $state['entities'][21]['health'] = 2;

        $result = HNS_PowerResolver::resolve('ranged_chebyshev_r2to3_2hits', 10, ['target_entity_id' => 21], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][21]['health']);
        $this->assertSame(1, $result['state']['entities'][21]['shield_broken']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'ranged_chebyshev_r2to3_2hits'],
            ['type' => 'shieldBroken', 'source_entity_id' => 21, 'damage_absorbed' => 1],
        ], $result['events']);
    }

    public function testMultiHitRangedCannotHitAdjacentTarget(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Target is out of range for ranged_chebyshev_r2to3_2hits.');

        HNS_PowerResolver::resolve('ranged_chebyshev_r2to3_2hits', 10, ['target_entity_id' => 20], $this->state, $this->powers);
    }

    public function testRangedAttackCannotHitThroughObstacle(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][2]['type'] = 'pillar';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Target is not in line of sight for ranged_chebyshev_r2to3_2hits.');

        HNS_PowerResolver::resolve('ranged_chebyshev_r2to3_2hits', 10, ['target_entity_id' => 21], $state, $this->powers);
    }

    public function testPushingMeleeDamagesAndPushesOrthogonalTarget(): void
    {
        $state = $this->state;
        $state['entities'][20]['health'] = 5;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);

        $result = HNS_PowerResolver::resolve('melee_ortho_3dmg_push2', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][20]['health']);
        $this->assertSame(3, $result['state']['entities'][20]['tile_id']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_3dmg_push2'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 20, 'damage' => 3, 'target_health' => 2],
            ['type' => 'monsterMove', 'source_entity_id' => 20, 'target_tile_id' => 3],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_PUSH_OR_PULL, 'source_entity_id' => 10, 'target_entity_ids' => [20]],
        ], $result['events']);
    }

    public function testPushingRangedHitsAtChebyshevRangeTwoAndPushesTwoTiles(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][10] = ['id' => 10, 'x' => 3, 'y' => 3, 'type' => 'floor'];
        $state['tiles'][11] = ['id' => 11, 'x' => 4, 'y' => 4, 'type' => 'floor'];
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'tile_id' => 5, 'health' => 5, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('ranged_chebyshev_r1to2_4dmg_push2', 10, ['target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(11, $result['state']['entities'][30]['tile_id']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'ranged_chebyshev_r1to2_4dmg_push2'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 30, 'damage' => 4, 'target_health' => 1],
            ['type' => 'monsterMove', 'source_entity_id' => 30, 'target_tile_id' => 10],
            ['type' => 'monsterMove', 'source_entity_id' => 30, 'target_tile_id' => 11],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_PUSH_OR_PULL, 'source_entity_id' => 10, 'target_entity_ids' => [30]],
        ], $result['events']);
    }

    public function testPushingRangedCannotHitAtChebyshevRangeThree(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'tile_id' => 10, 'health' => 5, 'state' => 'active'];
        $state['tiles'][10] = ['id' => 10, 'x' => 3, 'y' => 3, 'type' => 'floor'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Target is out of range for ranged_chebyshev_r1to2_push1.');

        HNS_PowerResolver::resolve('ranged_chebyshev_r1to2_push1', 10, ['target_entity_id' => 30], $state, $this->powers);
    }

    public function testWhirlwindCountsAsAMovementPowerOnlyWhenTheHeroSteps(): void
    {
        $stay = HNS_PowerResolver::resolve('move_then_area_chebyshev_d1_1dmg', 10, ['target_tile_id' => 1], $this->state, $this->powers);
        $step = HNS_PowerResolver::resolve('move_then_area_chebyshev_d1_1dmg', 10, ['target_tile_id' => 8], $this->state, $this->powers);

        $this->assertNotContains(HNS_FreeActionEngine::EVENT_AFTER_MOVEMENT_POWER, array_column($stay['events'], 'type'));
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_MOVEMENT_POWER, 'source_entity_id' => 10, 'target_tile_id' => 8], $step['events']);
    }

    public function testSpikyDamageHeroWhenAttackingOrthogonallyAdjacentMonster(): void
    {
        $state = $this->state;
        $state['level_monster_abilities'] = ['spiky'];

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(9, $result['state']['entities'][10]['health']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 20, 'damage' => 1, 'target_health' => 1],
            ['type' => 'entityDamaged', 'source_entity_id' => 20, 'target_entity_id' => 10, 'damage' => 1, 'target_health' => 9],
            ['type' => 'spikyDamage', 'source_entity_id' => 20, 'target_entity_id' => 10, 'damage' => 1],
        ], $result['events']);
    }

    public function testSpikyDoNotDamageHeroWhenAttackingDiagonally(): void
    {
        $state = $this->state;
        $state['level_monster_abilities'] = ['spiky'];

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 22], $state, $this->powers);

        $this->assertSame(10, $result['state']['entities'][10]['health']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 22, 'damage' => 1, 'target_health' => 2],
        ], $result['events']);
    }

    public function testSpikyDamagesWhirlwindOnceForItsOrthogonalHitOnly(): void
    {
        $state = $this->state;
        $state['level_monster_abilities'] = ['spiky'];

        $result = HNS_PowerResolver::resolve('move_then_area_chebyshev_d1_1dmg', 10, ['target_tile_id' => 1], $state, $this->powers);

        $this->assertSame(9, $result['state']['entities'][10]['health']);
        $this->assertSame(
            [['type' => 'spikyDamage', 'source_entity_id' => 20, 'target_entity_id' => 10, 'damage' => 1]],
            array_values(array_filter($result['events'], static fn (array $e): bool => $e['type'] === 'spikyDamage'))
        );
    }

    public function testSpikyDoNotDamageHeroWhenAttackingAtRangeTwo(): void
    {
        $state = $this->state;
        $state['level_monster_abilities'] = ['spiky'];

        $result = HNS_PowerResolver::resolve('pull_ortho_a1', 10, ['selected_tile_id' => 2, 'target_entity_ids' => [21]], $state, $this->powers);

        $this->assertSame(10, $result['state']['entities'][10]['health']);
        $this->assertNotContains('spikyDamage', array_column($result['events'], 'type'));
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_PUSH_OR_PULL, 'source_entity_id' => 10, 'target_entity_ids' => [20, 21, 22]], $result['events']);
    }

    public function testGlobalShieldAbilityDoesNotShieldEveryMonster(): void
    {
        $state = $this->state;
        $state['level_monster_abilities'] = ['shield'];

        $result = HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_2dmg'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
        ], $result['events']);
    }

    public function testShieldedMonsterAbsorbsFirstDamageRegardlessOfAmount(): void
    {
        $state = $this->state;
        $state['entities'][20]['has_shield'] = true;

        $result = HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][20]['health']);
        $this->assertSame(1, $result['state']['entities'][20]['shield_broken']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_2dmg'],
            ['type' => 'shieldBroken', 'source_entity_id' => 20, 'damage_absorbed' => 2],
        ], $result['events']);
    }

    public function testShieldedMonsterAbsorbsEveryHitFromTheFirstAttack(): void
    {
        $state = $this->state;
        $state['entities'][20]['health'] = 5;
        $state['entities'][20]['has_shield'] = true;

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg_3hits', 10, ['target_entity_ids' => [20, 20, 20]], $state, $this->powers);

        $this->assertSame(5, $result['state']['entities'][20]['health']);
        $this->assertSame('active', $result['state']['entities'][20]['state']);
        $this->assertSame(1, $result['state']['entities'][20]['shield_broken']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg_3hits'],
            ['type' => 'shieldBroken', 'source_entity_id' => 20, 'damage_absorbed' => 3],
        ], $result['events']);
    }

    public function testShieldLoadedFromDatabaseAbsorbsDamageAndBreaks(): void
    {
        $state = $this->state;
        $state['entities'][20]['has_shield'] = '1';
        $state['entities'][20]['shield_broken'] = '0';

        $result = HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][20]['health']);
        $this->assertSame(1, $result['state']['entities'][20]['shield_broken']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_2dmg'],
            ['type' => 'shieldBroken', 'source_entity_id' => 20, 'damage_absorbed' => 2],
        ], $result['events']);
    }

    public function testPushAndPullResolveEachStackedGoblinShieldOnceAfterFatalCollision(): void
    {
        foreach (['push_ortho_3tiles', 'pull_chebyshev_a1'] as $key) {
            $state = $this->state;
            $state['entities'] = [10 => $state['entities'][10],
                20 => ['id' => 20, 'type' => 'monster', 'tile_id' => 2, 'health' => 1, 'state' => 'active']];
            foreach ([30, 31] as $id) {
                $state['entities'][$id] = ['id' => $id, 'type' => 'monster', 'type_arg' => 1,
                    'tile_id' => 3, 'health' => 2, 'state' => 'active', 'has_shield' => 1];
            }
            $powers = $this->powers;
            $powers['pull_chebyshev_a1']['pull_distance'] = 3;
            $result = HNS_PowerResolver::resolve($key, 10, ['target_entity_id' => 20, 'selected_tile_id' => 3], $state, $powers);
            $this->assertSame('dead', $result['state']['entities'][20]['state']);
            $this->assertSame(2, $result['state']['entities'][20]['tile_id']);
            foreach ([30, 31] as $id) {
                $this->assertSame(2, $result['state']['entities'][$id]['health']);
                $this->assertSame(1, $result['state']['entities'][$id]['shield_broken']);
                $breaks = array_filter($result['events'], static fn($e) => $e['type'] === 'shieldBroken' && $e['source_entity_id'] === $id);
                $this->assertCount(1, $breaks);
            }
        }
    }

    public function testDeadPushedMonsterDoesNotHitTheBlockingShieldAgain(): void
    {
        $state = $this->state;
        $state['entities'] = [10 => $state['entities'][10],
            20 => ['id' => 20, 'type' => 'monster', 'tile_id' => 2, 'health' => 1, 'state' => 'active'],
            30 => ['id' => 30, 'type' => 'monster', 'tile_id' => 3, 'health' => 2, 'state' => 'active', 'has_shield' => 1]];
        $result = HNS_PowerResolver::resolve('push_ortho_3tiles', 10, ['target_entity_id' => 20], $state, $this->powers);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame(2, $result['state']['entities'][30]['health']);
        $this->assertSame(1, $result['state']['entities'][30]['shield_broken']);
        $hits = array_filter($result['events'], static fn($e) => ($e['target_entity_id'] ?? null) === 30 && $e['type'] === 'entityDamaged');
        $this->assertCount(0, $hits);
    }

    public function testShieldedTargetStillGetsPushedAndCollisionBreaksBlockingShield(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][20] = ['id' => 20, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active', 'has_shield' => '1', 'shield_broken' => '0'];
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 3, 'health' => 2, 'state' => 'active', 'has_shield' => '1', 'shield_broken' => '0'];

        $result = HNS_PowerResolver::resolve('melee_ortho_3dmg_push2', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame(1, $result['state']['entities'][20]['shield_broken']);
        $this->assertSame(2, $result['state']['entities'][30]['health']);
        $this->assertSame(1, $result['state']['entities'][30]['shield_broken']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_3dmg_push2'],
            ['type' => 'shieldBroken', 'source_entity_id' => 20, 'damage_absorbed' => 3],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
            ['type' => 'shieldBroken', 'source_entity_id' => 30, 'damage_absorbed' => 1],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_PUSH_OR_PULL, 'source_entity_id' => 10, 'target_entity_ids' => [20]],
        ], $result['events']);
    }

    public function testBrokenShieldDoesNotAbsorbLaterDamage(): void
    {
        $state = $this->state;
        $state['entities'][20]['has_shield'] = true;
        $state['entities'][20]['shield_broken'] = true;

        $result = HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_2dmg'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
        ], $result['events']);
    }

    public function testOrthogonalMeleeDamagesOrthogonalTargetForTwoDamage(): void
    {
        $result = HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_entity_id' => 20], $this->state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_ortho_2dmg'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
        ], $result['events']);
    }

    public function testOrthogonalMeleeCannotHitAdjacentDiagonalTarget(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Target is out of range for melee_ortho_2dmg.');

        HNS_PowerResolver::resolve('melee_ortho_2dmg', 10, ['target_entity_id' => 22], $this->state, $this->powers);
    }

    public function testDashMovesHeroAndEmitsDashAndCardPlayedEvents(): void
    {
        $state = $this->state;
        unset($state['entities'][22]);

        $result = HNS_PowerResolver::resolve('dash_ortho_d1to2', 10, ['target_tile_id' => 6], $state, $this->powers);

        $this->assertSame(6, $result['state']['entities'][10]['tile_id']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'dash_ortho_d1to2'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_MOVEMENT_POWER, 'source_entity_id' => 10, 'target_tile_id' => 6],
        ], $result['events']);
    }

    public function testReinforceTargetsHeroAndEnablesNextCard(): void
    {
        $state = $this->state;
        $state['entities'][11] = ['id' => 11, 'type' => 'hero', 'owner' => 2, 'tile_id' => 4, 'health' => 10, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('reinforce_chebyshev_r1', 10, ['target_entity_id' => 11], $state, $this->powers);

        $this->assertSame($state, $result['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'reinforce_chebyshev_r1'],
            ['type' => HNS_FreeActionEngine::EVENT_REINFORCE_NEXT_CARD, 'source_entity_id' => 10, 'target_entity_id' => 11],
        ], $result['events']);
    }

    public function testLongReinforceCanTargetHeroAtRangeThree(): void
    {
        $state = $this->state;
        $state['entities'][11] = ['id' => 11, 'type' => 'hero', 'owner' => 2, 'tile_id' => 5, 'health' => 10, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('reinforce_chebyshev_r3', 10, ['target_entity_id' => 11], $state, $this->powers);

        $this->assertSame(HNS_FreeActionEngine::EVENT_REINFORCE_NEXT_CARD, $result['events'][1]['type']);
    }

    public function testShortReinforceCannotTargetHeroAtRangeTwo(): void
    {
        $state = $this->state;
        $state['entities'][11] = ['id' => 11, 'type' => 'hero', 'owner' => 2, 'tile_id' => 5, 'health' => 10, 'state' => 'active'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Reinforce target is out of range for reinforce_chebyshev_r1.');

        HNS_PowerResolver::resolve('reinforce_chebyshev_r1', 10, ['target_entity_id' => 11], $state, $this->powers);
    }

    public function testDashClearsSlimedStatus(): void
    {
        $state = $this->state;
        unset($state['entities'][22]);
        $state['entities'][10]['status'] = 'slimed';

        $result = HNS_PowerResolver::resolve('dash_ortho_d1to2', 10, ['target_tile_id' => 6], $state, $this->powers);

        $this->assertSame(6, $result['state']['entities'][10]['tile_id']);
        $this->assertNull($result['state']['entities'][10]['status']);
    }

    public function testSlimedHeroCannotJump(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'type_arg' => 2, 'tile_id' => 8, 'health' => 2, 'state' => 'active'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slimed heroes cannot move with jump_chebyshev_d1to2.');

        HNS_PowerResolver::resolve('jump_chebyshev_d1to2', 10, ['target_tile_id' => 3], $state, $this->powers);
    }

    public function testSlimedHeroCannotDashAttack(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'type_arg' => 2, 'tile_id' => 8, 'health' => 2, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 3, 'health' => 2, 'state' => 'active'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slimed heroes cannot move with dash_attack_ortho_d1to2_2dmg.');

        HNS_PowerResolver::resolve('dash_attack_ortho_d1to2_2dmg', 10, ['selected_tile_id' => 2, 'target_entity_id' => 31], $state, $this->powers);
    }

    public function testSlimedHeroCannotUseMoveThenAreaAttack(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'type_arg' => 2, 'tile_id' => 8, 'health' => 2, 'state' => 'active'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slimed heroes cannot move with move_then_area_ortho_d1_2dmg.');

        HNS_PowerResolver::resolve('move_then_area_ortho_d1_2dmg', 10, ['target_tile_id' => 2], $state, $this->powers);
    }

    public function testSlimedHeroCanUseAreaAroundSelf(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][10]['status'] = 'slimed';

        $result = HNS_PowerResolver::resolve('area_around_self_ortho_1dmg', 10, [], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][10]['tile_id']);
        $this->assertSame('slimed', $result['state']['entities'][10]['status']);
        $this->assertSame(1, $result['state']['entities'][20]['health']);
    }

    public function testDashCannotMoveDiagonally(): void
    {
        $state = $this->state;
        unset($state['entities'][22]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Dash target is out of range.');

        HNS_PowerResolver::resolve('dash_ortho_d1to2', 10, ['target_tile_id' => 4], $state, $this->powers);
    }

    public function testDashDamagesWeakestBlockingMonsterAndDoesNotMoveWhenTileRemainsBlocked(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][20]['health'] = 2;
        $state['entities'][24] = ['id' => 24, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 3, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('dash_ortho_d1to2', 10, ['target_tile_id' => 2], $state, $this->powers);

        $this->assertSame(9, $result['state']['entities'][10]['health']);
        $this->assertSame(1, $result['state']['entities'][20]['health']);
        $this->assertSame(1, $result['state']['entities'][10]['tile_id']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'dash_ortho_d1to2'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 10, 'damage' => 1, 'target_health' => 9],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 20, 'damage' => 1, 'target_health' => 1],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 24, 'damage' => 1, 'target_health' => 2],
        ], $result['events']);
    }

    public function testDashKillsBlockingMonsterAndMovesIntoFreedTile(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][20]['health'] = 1;

        $result = HNS_PowerResolver::resolve('dash_ortho_d1to2', 10, ['target_tile_id' => 2], $state, $this->powers);

        $this->assertSame(9, $result['state']['entities'][10]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame(2, $result['state']['entities'][10]['tile_id']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'dash_ortho_d1to2'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 10, 'damage' => 1, 'target_health' => 9],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_MOVEMENT_POWER, 'source_entity_id' => 10, 'target_tile_id' => 2],
        ], $result['events']);
    }

    public function testDashCannotTargetObstacle(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Dash target is not available.');

        HNS_PowerResolver::resolve('dash_ortho_d1to2', 10, ['target_tile_id' => 9], $state, $this->powers);
    }

    public function testPullPullsEveryMonsterInAreaAndEmitsPullEvent(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][23]);

        $result = HNS_PowerResolver::resolve(
            'pull_ortho_a1',
            10,
            ['selected_tile_id' => 2, 'target_entity_ids' => [21]],
            $state,
            $this->powers
        );

        $this->assertSame('dead', $result['state']['entities'][21]['state']);
        $this->assertSame(0, $result['state']['entities'][21]['health']);
        $this->assertSame(2, $result['state']['entities'][21]['tile_id']);
        $this->assertSame(2, $result['state']['entities'][22]['tile_id']);
        $this->assertSame(2, $result['state']['entities'][22]['health']);
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_PUSH_OR_PULL, 'source_entity_id' => 10, 'target_entity_ids' => [21, 22]], $result['events']);
    }

    public function testPullCanSelectTileAtDiagonalRangeTwo(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][23]);
        $state['entities'][22]['tile_id'] = 7;

        $result = HNS_PowerResolver::resolve(
            'pull_ortho_a1',
            10,
            ['selected_tile_id' => 5],
            $state,
            $this->powers
        );

        $this->assertSame(5, $result['state']['entities'][22]['tile_id']);
        $this->assertSame(3, $result['state']['entities'][22]['health']);
    }

    public function testPullRequiresAtLeastOneTargetInArea(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][22], $state['entities'][23]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No pull target in area.');

        HNS_PowerResolver::resolve(
            'pull_ortho_a1',
            10,
            ['selected_tile_id' => 6, 'target_entity_ids' => [21]],
            $state,
            $this->powers
        );
    }

    public function testPullCannotBeCastThroughObstacle(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][2]['type'] = 'pillar';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Selected tile is not in line of sight for pull power.');

        HNS_PowerResolver::resolve('pull_ortho_a1', 10, ['selected_tile_id' => 3, 'target_entity_ids' => [21]], $state, $this->powers);
    }

    public function testPullIgnoresIncompleteSelectedTargetListAndAffectsFullArea(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][22]);

        $result = HNS_PowerResolver::resolve(
            'pull_chebyshev_a1',
            10,
            ['selected_tile_id' => 2, 'target_entity_ids' => [21]],
            $state,
            $this->powers
        );

        $this->assertSame(2, $result['state']['entities'][21]['tile_id']);
        $this->assertSame(2, $result['state']['entities'][23]['tile_id']);
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_PUSH_OR_PULL, 'source_entity_id' => 10, 'target_entity_ids' => [21, 23]], $result['events']);
    }

    public function testPullResolvesSmallMonstersBeforeBigMonsters(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'big', 'tile_id' => 2, 'health' => 3, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 8, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve(
            'pull_ortho_a1',
            10,
            ['selected_tile_id' => 4, 'target_entity_ids' => [30, 31]],
            $state,
            $this->powers
        );

        $this->assertSame('active', $result['state']['entities'][31]['state']);
        $this->assertSame(1, $result['state']['entities'][31]['health']);
        $this->assertSame(2, $result['state']['entities'][30]['health']);
        $this->assertSame(2, $result['state']['entities'][30]['tile_id']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'pull_ortho_a1'],
            ['type' => 'monsterMove', 'source_entity_id' => 31, 'target_tile_id' => 4],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 30, 'damage' => 1, 'target_health' => 2],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 31, 'damage' => 1, 'target_health' => 1],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_PUSH_OR_PULL, 'source_entity_id' => 10, 'target_entity_ids' => [31, 30]],
        ], $result['events']);
    }

    public function testPullCollisionDamagesMovedMonstersAndMonstersAlreadyOnTargetTile(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 3, 'health' => 1, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 1, 'state' => 'active'];
        $state['entities'][32] = ['id' => 32, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];
        $state['entities'][33] = ['id' => 33, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve(
            'pull_chebyshev_a1',
            10,
            ['selected_tile_id' => 2, 'target_entity_ids' => [30, 31]],
            $state,
            $this->powers
        );

        foreach ([30, 32, 33] as $entityId) {
            $this->assertSame('dead', $result['state']['entities'][$entityId]['state']);
            $this->assertSame(0, $result['state']['entities'][$entityId]['health']);
        }
        $this->assertSame('active', $result['state']['entities'][31]['state']);
        $this->assertSame(1, $result['state']['entities'][31]['health']);
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 30], $result['events']);
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 32], $result['events']);
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 33], $result['events']);
    }

    public function testPullCollisionDistributesDamageAcrossBigMonsters(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'big', 'tile_id' => 3, 'health' => 4, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'big', 'tile_id' => 7, 'health' => 4, 'state' => 'active'];
        $state['entities'][32] = ['id' => 32, 'type' => 'monster', 'monster_size' => 'big', 'tile_id' => 2, 'health' => 4, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve(
            'pull_chebyshev_a1',
            10,
            ['selected_tile_id' => 2, 'target_entity_ids' => [30, 31]],
            $state,
            $this->powers
        );

        $this->assertSame(3, $result['state']['entities'][30]['health']);
        $this->assertSame(3, $result['state']['entities'][31]['health']);
        $this->assertSame(2, $result['state']['entities'][32]['health']);
        $this->assertSame('active', $result['state']['entities'][30]['state']);
        $this->assertSame('active', $result['state']['entities'][31]['state']);
        $this->assertSame('active', $result['state']['entities'][32]['state']);
        $this->assertContains(['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 30, 'damage' => 1, 'target_health' => 3], $result['events']);
        $this->assertContains(['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 31, 'damage' => 1, 'target_health' => 3], $result['events']);
        $this->assertContains(['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 32, 'damage' => 1, 'target_health' => 2], $result['events']);
    }

    public function testPullResolvesEachPulledMonsterSequentiallyAgainstCurrentBoard(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 2, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 3, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve(
            'pull_chebyshev_a1',
            10,
            ['selected_tile_id' => 2, 'target_entity_ids' => [30, 31]],
            $state,
            $this->powers
        );

        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(2, $result['state']['entities'][31]['health']);
        $this->assertSame('active', $result['state']['entities'][30]['state']);
        $this->assertSame('active', $result['state']['entities'][31]['state']);
        $this->assertSame(2, $result['state']['entities'][30]['tile_id']);
        $this->assertSame(7, $result['state']['entities'][31]['tile_id']);
        $this->assertContains(['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 30, 'damage' => 1, 'target_health' => 1], $result['events']);
        $this->assertContains(['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 31, 'damage' => 1, 'target_health' => 2], $result['events']);
    }

    public function testPullCanDamageBossOnSelectedTile(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 2, 'state' => 'active'];
        $state['entities'][900] = ['id' => 900, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 1, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 8, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('pull_chebyshev_a1', 10, ['selected_tile_id' => 2, 'target_entity_ids' => [30]], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(7, $result['state']['entities'][900]['health']);
        $this->assertContains(['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 900, 'damage' => 1, 'target_health' => 7], $result['events']);
    }

    public function testDrainIgnoresShieldAndHealsOnlyOneHealth(): void
    {
        $state = $this->state;
        $state['entities'][10]['health'] = 7;
        $state['entities'][20] = ['id' => 20, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 3, 'state' => 'active', 'has_shield' => '1', 'shield_broken' => '0'];

        $result = HNS_PowerResolver::resolve('drain_ortho_3dmg_ignore_shield', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame('0', $result['state']['entities'][20]['shield_broken']);
        $this->assertSame(8, $result['state']['entities'][10]['health']);
        $this->assertNotContains('shieldBroken', array_column($result['events'], 'type'));
        $this->assertContains(['type' => 'entityHealed', 'source_entity_id' => 10, 'target_entity_id' => 10, 'heal' => 1, 'target_health' => 8], $result['events']);
    }

    public function testDrainCanTargetAdjacentDiagonalMonster(): void
    {
        $state = $this->state;
        $state['entities'][10]['health'] = 7;
        $state['entities'][22] = ['id' => 22, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 4, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('drain_chebyshev_ignore_shield', 10, ['target_entity_id' => 22], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][22]['health']);
        $this->assertSame(8, $result['state']['entities'][10]['health']);
    }

    public function testDrainHealsAfterSpikyDamage(): void
    {
        $state = $this->state;
        $state['level_monster_abilities'] = ['spiky'];
        $state['entities'][10]['health'] = 1;

        $result = HNS_PowerResolver::resolve('drain_ortho_ignore_shield', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][10]['health']);
        $this->assertSame('active', $result['state']['entities'][10]['state']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'drain_ortho_ignore_shield'],
            ['type' => 'entityDamaged', 'source_entity_id' => 10, 'target_entity_id' => 20, 'damage' => 1, 'target_health' => 1],
            ['type' => 'spikyDamage', 'source_entity_id' => 20, 'target_entity_id' => 10, 'damage' => 1],
            ['type' => 'entityHealed', 'source_entity_id' => 10, 'target_entity_id' => 10, 'heal' => 1, 'target_health' => 1],
        ], $result['events']);
    }

    public function testAreaAttackDamagesOrthogonalAreaAndIgnoresShield(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][10] = ['id' => 10, 'x' => 3, 'y' => 1, 'type' => 'floor'];
        $state['tiles'][11] = ['id' => 11, 'x' => 3, 'y' => 2, 'type' => 'floor'];
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 11, 'health' => 2, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 2, 'state' => 'active', 'has_shield' => '1', 'shield_broken' => '0'];
        $state['entities'][32] = ['id' => 32, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 5, 'health' => 2, 'state' => 'active'];
        $state['entities'][33] = ['id' => 33, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 10, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('area_attack_ortho_r1to2_a2_ignore_shield', 10, ['target_tile_id' => 7], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][30]['health']);
        $this->assertSame(0, $result['state']['entities'][31]['health']);
        $this->assertSame(0, $result['state']['entities'][32]['health']);
        $this->assertSame(0, $result['state']['entities'][33]['health']);
        $this->assertSame('0', $result['state']['entities'][31]['shield_broken']);
        $this->assertNotContains('shieldBroken', array_column($result['events'], 'type'));
    }

    public function testAreaAttackCanUseClickedMonsterTile(): void
    {
        $state = $this->state;
        $state['entities'][20]['health'] = 2;

        $result = HNS_PowerResolver::resolve('area_attack_ortho_r1to2_a0_ignore_shield', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(0, $result['state']['entities'][20]['health']);
    }

    public function testOrthogonalAreaDoesNotHitDiagonalsAtDistanceTwo(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 3, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 3, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('area_attack_ortho_r1to2_a2_ignore_shield', 10, ['target_tile_id' => 2], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(3, $result['state']['entities'][31]['health']);
    }

    public function testHealCanTargetPartnerWithinRangeAndIsCapped(): void
    {
        $state = $this->state;
        $state['entities'][11] = ['id' => 11, 'type' => 'hero', 'owner' => 2, 'tile_id' => 4, 'health' => 8, 'state' => 'active'];
        $state['players'] = [1 => ['id' => 1, 'max_health' => 10], 2 => ['id' => 2, 'max_health' => 10]];

        $result = HNS_PowerResolver::resolve('heal_chebyshev_r2_h3', 10, ['target_entity_id' => 11], $state, $this->powers);

        $this->assertSame(10, $result['state']['entities'][11]['health']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'heal_chebyshev_r2_h3'],
            ['type' => 'entityHealed', 'source_entity_id' => 10, 'target_entity_id' => 11, 'heal' => 2, 'target_health' => 10],
        ], $result['events']);
    }

    public function testMultiPlayDashAttackMovesAndHitsOneTargetPerUse(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 3, 'health' => 2, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 4, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('dash_attack_ortho_d1to2_1dmg_2plays', 10, ['selected_tile_id' => 2, 'target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(2, $result['state']['entities'][31]['health']);
        $this->assertContains(['type' => HNS_FreeActionEngine::EVENT_AFTER_DASH_ATTACK, 'source_entity_id' => 10, 'power_key' => 'dash_attack_ortho_d1to2_1dmg_2plays'], $result['events']);
    }

    public function testDashAttackCanHitOneTilePastDashRange(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 3, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('dash_attack_ortho_d1to2_1dmg', 10, ['selected_tile_id' => 2, 'target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][30]['health']);
    }

    public function testDashAttackUsesSelectedDestinationTile(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('dash_attack_ortho_d1to2_1dmg_2plays', 10, ['selected_tile_id' => 4, 'target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(4, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][30]['health']);
    }

    public function testDashAttackCanDashToEmptyDestinationAndHitNothing(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);

        $result = HNS_PowerResolver::resolve('dash_attack_ortho_d1to2_2dmg_2plays', 10, ['selected_tile_id' => 3, 'target_tile_id' => 3], $state, $this->powers);

        $this->assertSame(3, $result['state']['entities'][10]['tile_id']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'dash_attack_ortho_d1to2_2dmg_2plays'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_MOVEMENT_POWER, 'source_entity_id' => 10, 'target_tile_id' => 3],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_DASH_ATTACK, 'source_entity_id' => 10, 'power_key' => 'dash_attack_ortho_d1to2_2dmg_2plays'],
        ], $result['events']);
    }

    public function testDashAttackTriggersSpikyAfterMovingIntoMelee(): void
    {
        $state = $this->state;
        $state['level_monster_abilities'] = ['spiky'];
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 3, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('dash_attack_ortho_d1to2_2dmg_2plays', 10, ['selected_tile_id' => 2, 'target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(9, $result['state']['entities'][10]['health']);
        $this->assertSame(0, $result['state']['entities'][30]['health']);
        $this->assertContains(['type' => 'spikyDamage', 'source_entity_id' => 30, 'target_entity_id' => 10, 'damage' => 1], $result['events']);
    }

    public function testMultiPlayDashAttackDealsTwoDamageOncePerUse(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 3, 'health' => 3, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 4, 'health' => 3, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('dash_attack_ortho_d1to2_2dmg_3plays', 10, ['selected_tile_id' => 2, 'target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(3, $result['state']['entities'][31]['health']);
    }

    public function testAreaAroundSelfDamagesAroundCurrentHeroTileWithoutMoving(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 2, 'health' => 2, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 5, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('area_around_self_ortho_1dmg', 10, [], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(2, $result['state']['entities'][31]['health']);
    }

    public function testAreaAroundSelfDefaultsZeroTargetTileToCurrentHeroTile(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);

        $result = HNS_PowerResolver::resolve('area_around_self_ortho_1dmg', 10, ['target_tile_id' => 0, 'selected_tile_id' => 0], $state, $this->powers);

        $this->assertSame(1, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][20]['health']);
    }

    public function testMoveThenAreaAttackMovesThenDamagesAroundLandingTile(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 7, 'health' => 2, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 5, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('move_then_area_chebyshev_d1_1dmg', 10, ['target_tile_id' => 4], $state, $this->powers);

        $this->assertSame(4, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][30]['health']);
        $this->assertSame(1, $result['state']['entities'][31]['health']);
    }

    public function testJumpPushCrossesPitWithoutDamage(): void
    {
        $state = $this->state;
        $state['entities'] = [10 => $state['entities'][10], 20 => $state['entities'][20]];
        $state['tiles'][3]['type'] = 'hole';
        $state['tiles'][10] = ['id' => 10, 'x' => 3, 'y' => 0, 'type' => 'floor'];
        $result = HNS_PowerResolver::resolve('jump_chebyshev_d1to2_push1', 10, ['target_tile_id' => 2], $state, $this->powers);
        $this->assertSame(10, $result['state']['entities'][20]['tile_id']);
        $this->assertSame($state['entities'][20]['health'], $result['state']['entities'][20]['health']);
    }

    public function testOnlyEvilEyeCanLandOnPits(): void
    {
        $state = $this->state;
        $state['tiles'][3]['type'] = 'hole';
        $state['entities'] = [10 => $state['entities'][10], 20 => $state['entities'][20]];
        $state['entities'][20]['type_arg'] = 3;
        $state['entities'][20]['health'] = 10;
        $powers = $this->powers;
        $powers['push_ortho_3tiles']['push_distance'] = 1;
        $result = HNS_PowerResolver::resolve('push_ortho_3tiles', 10, ['target_entity_id' => 20], $state, $powers);
        $this->assertSame(3, $result['state']['entities'][20]['tile_id']);
        $this->assertSame(10, $result['state']['entities'][20]['health']);
        foreach ([1, 2, 3, 4, 5, 6, 7] as $type) {
            $this->assertSame($type === 3, HNS_BoardRules::canTraverseTerrain(
                ['type' => 'hole'], ['type' => 'monster', 'type_arg' => $type]
            ));
        }
        $this->assertFalse(HNS_BoardRules::canTraverseTerrain(['type' => 'wall'], ['type' => 'monster', 'type_arg' => 3]));
    }

    public function testPushCrossesPitsAndAppliesFallDamageOnlyWhenBlocked(): void
    {
        foreach ([
            [1, 1, 'floor', 4, 10],
            [3, 1, 'floor', 5, 10],
            [1, 2, 'floor', 5, 10],
            [1, 1, 'wall', 2, 8],
            [1, 2, 'wall', 2, 7],
            [3, 1, 'wall', 2, 7],
        ] as [$distance, $holes, $landing, $expectedTile, $health]) {
            $state = $this->state;
            $state['tiles'] = [];
            for ($x = 0; $x < 7; $x++) {
                $state['tiles'][$x + 1] = ['id' => $x + 1, 'x' => $x, 'y' => 0,
                    'type' => $x >= 2 && $x < 2 + $holes ? 'hole' : ($x === 2 + $holes ? $landing : 'floor')];
            }
            $state['entities'] = [10 => $state['entities'][10], 20 => $state['entities'][20]];
            $state['entities'][10]['tile_id'] = 1;
            $state['entities'][20]['tile_id'] = 2;
            $state['entities'][20]['health'] = 10;
            $powers = $this->powers;
            $powers['push_ortho_3tiles']['push_distance'] = $distance;
            $result = HNS_PowerResolver::resolve('push_ortho_3tiles', 10, ['target_entity_id' => 20], $state, $powers);
            $this->assertSame($expectedTile, $result['state']['entities'][20]['tile_id']);
            $this->assertSame($health, $result['state']['entities'][20]['health']);
        }
    }

    public function testPushPushesOrthogonalTargetWithoutDamage(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][10] = ['id' => 10, 'x' => 3, 'y' => 0, 'type' => 'floor'];
        $state['tiles'][11] = ['id' => 11, 'x' => 4, 'y' => 0, 'type' => 'floor'];
        $state['entities'][20]['health'] = 2;

        $result = HNS_PowerResolver::resolve('push_ortho_3tiles', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][20]['health']);
        $this->assertSame(11, $result['state']['entities'][20]['tile_id']);
    }

    public function testChebyshevPushCanPushDiagonalTarget(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][23]);
        $state['tiles'][10] = ['id' => 10, 'x' => 2, 'y' => 2, 'type' => 'floor'];
        $state['tiles'][11] = ['id' => 11, 'x' => 3, 'y' => 3, 'type' => 'floor'];
        $state['entities'][22] = ['id' => 22, 'type' => 'monster', 'monster_size' => 'small', 'tile_id' => 4, 'health' => 2, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('push_chebyshev_3tiles', 10, ['target_entity_id' => 22], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][22]['health']);
        $this->assertSame(11, $result['state']['entities'][22]['tile_id']);
    }

    public function testPushPushesAndDamages(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][10] = ['id' => 10, 'x' => 3, 'y' => 0, 'type' => 'floor'];
        $state['tiles'][11] = ['id' => 11, 'x' => 4, 'y' => 0, 'type' => 'floor'];
        $state['entities'][20]['health'] = 3;

        $result = HNS_PowerResolver::resolve('push_chebyshev_3tiles_1dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][20]['health']);
        $this->assertSame(11, $result['state']['entities'][20]['tile_id']);
    }

    public function testJumpIgnoresObstacles(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][2]['type'] = 'wall';

        $result = HNS_PowerResolver::resolve('jump_chebyshev_d1to2', 10, ['target_tile_id' => 3], $state, $this->powers);

        $this->assertSame(3, $result['state']['entities'][10]['tile_id']);
    }

    public function testJumpCannotLandOnMonster(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Jump target is occupied for jump_chebyshev_d1to2.');

        HNS_PowerResolver::resolve('jump_chebyshev_d1to2', 10, ['target_tile_id' => 2], $this->state, $this->powers);
    }

    public function testPushingJumpPushesMonsterOnLandingTile(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][10] = ['id' => 10, 'x' => 2, 'y' => 0, 'type' => 'floor'];
        $state['entities'][20]['health'] = 2;

        $result = HNS_PowerResolver::resolve('jump_chebyshev_d1to2_push1', 10, ['target_tile_id' => 2], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(3, $result['state']['entities'][20]['tile_id']);
        $this->assertSame(2, $result['state']['entities'][20]['health']);
    }

    public function testPushingJumpPushesAndDamagesMonsterOnLandingTile(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['tiles'][10] = ['id' => 10, 'x' => 2, 'y' => 0, 'type' => 'floor'];
        $state['entities'][20]['health'] = 2;

        $result = HNS_PowerResolver::resolve('jump_chebyshev_d1to2_push1_1dmg', 10, ['target_tile_id' => 2], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(3, $result['state']['entities'][20]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][20]['health']);
    }

    public function testJumpMovesMonsterToAdjacentFallbackAndDamagesWhenPushTileIsBlocked(): void
    {
        $state = $this->state;
        unset($state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][20]['health'] = 2;
        $state['tiles'][1]['type'] = 'wall';
        $state['entities'][30] = ['id' => 30, 'type' => 'monster', 'monster_size' => 'big', 'tile_id' => 3, 'health' => 4, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('jump_chebyshev_d1to2_push1', 10, ['target_tile_id' => 2], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][10]['tile_id']);
        $this->assertSame(4, $result['state']['entities'][20]['tile_id']);
        $this->assertSame(1, $result['state']['entities'][20]['health']);
    }

    public function testKamikazeExplodesWhenKilled(): void
    {
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['entities'][20] = ['id' => 20, 'type' => 'monster', 'type_arg' => 4, 'monster_size' => 'small', 'tile_id' => 2, 'health' => 1, 'state' => 'active', 'on_death' => 'explode'];

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 20], $state, $this->powers);

        $this->assertSame('dead', $result['state']['entities'][20]['state']);
        $this->assertSame(8, $result['state']['entities'][10]['health']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg'],
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_KILL, 'source_entity_id' => 10, 'target_entity_id' => 20, 'death_effect' => 'explode'],
            ['type' => 'monsterExplode', 'source_entity_id' => 20, 'target_entity_ids' => [10], 'target_health_by_entity_id' => [10 => 8], 'damage' => 2],
        ], $result['events']);
    }

    public function testBossAtZeroHealthStartsNextPhaseWithoutImmediateBossTurn(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';
        $bosses['slasher']['phases'][2] = ['health' => 8, 'move' => 2, 'move_metric' => 'chebyshev', 'range' => 1, 'range_metric' => 'chebyshev', 'damage' => 2, 'can_attack' => true, 'can_move' => true, 'can_attack_and_move' => true];
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['bosses'] = $bosses;
        $state['entities'][30] = ['id' => 30, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 1, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][30]['phase']);
        $this->assertSame(8, $result['state']['entities'][30]['health']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'melee_chebyshev_1dmg'],
            ['type' => 'bossPhaseDefeated', 'source_entity_id' => 30, 'boss_key' => 'slasher', 'phase' => 1],
            ['type' => 'bossPhaseStarted', 'source_entity_id' => 30, 'entity_id' => 30, 'boss_key' => 'slasher', 'phase' => 2, 'health' => 8],
        ], $result['events']);
    }

    public function testAreaAroundSelfBreaksBossShieldInsteadOfDamagingBoss(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['bosses'] = $bosses;
        $state['entities'][30] = ['id' => 30, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 3, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 2, 'state' => 'active', 'has_shield' => 1, 'shield_broken' => 0];

        $result = HNS_PowerResolver::resolve('area_around_self_ortho_2dmg', 10, [], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][30]['health']);
        $this->assertSame('active', $result['state']['entities'][30]['state']);
        $this->assertSame(3, $result['state']['entities'][30]['phase']);
        $this->assertSame(1, $result['state']['entities'][30]['shield_broken']);
        $this->assertSame([
            ['type' => HNS_FreeActionEngine::EVENT_AFTER_CARD_PLAYED, 'source_entity_id' => 10, 'power_key' => 'area_around_self_ortho_2dmg'],
            ['type' => 'shieldBroken', 'source_entity_id' => 30, 'damage_absorbed' => 2],
        ], $result['events']);
    }

    public function testPushingMeleeBreaksBossShieldInsteadOfDamagingBoss(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['bosses'] = $bosses;
        $state['entities'][30] = ['id' => 30, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 3, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 2, 'state' => 'active', 'has_shield' => 1, 'shield_broken' => 0];

        $result = HNS_PowerResolver::resolve('melee_ortho_3dmg_push2', 10, ['target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][30]['health']);
        $this->assertSame('active', $result['state']['entities'][30]['state']);
        $this->assertSame(1, $result['state']['entities'][30]['shield_broken']);
        $this->assertContains('shieldBroken', array_column($result['events'], 'type'));
        $this->assertNotContains('bossPhaseDefeated', array_column($result['events'], 'type'));
    }

    public function testAreaAttackAndDrainIgnoreBossShield(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['bosses'] = $bosses;
        $state['entities'][30] = ['id' => 30, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 3, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 4, 'state' => 'active', 'has_shield' => 1, 'shield_broken' => 0];

        $fireball = HNS_PowerResolver::resolve('area_attack_ortho_r1to2_a0_ignore_shield', 10, ['target_tile_id' => 2], $state, $this->powers);
        $leech = HNS_PowerResolver::resolve('drain_ortho_ignore_shield', 10, ['target_entity_id' => 30], $state, $this->powers);

        $this->assertSame(2, $fireball['state']['entities'][30]['health']);
        $this->assertSame(0, $fireball['state']['entities'][30]['shield_broken']);
        $this->assertSame(3, $leech['state']['entities'][30]['health']);
        $this->assertSame(0, $leech['state']['entities'][30]['shield_broken']);
    }

    public function testBossPhaseTransitionDoesNotMoveBeforeAttacking(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['bosses'] = $bosses;
        $state['monster_material'] = [];
        $state['boss_spawn_seed'] = 1;
        $state['level_monster_abilities'] = [];
        $state['entities'][10]['tile_id'] = 5;
        $state['entities'][30] = ['id' => 30, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 1, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('ranged_chebyshev_r2to3_2hits', 10, ['target_entity_ids' => [30]], $state, $this->powers);

        $this->assertSame(2, $result['state']['entities'][30]['tile_id']);
        $this->assertSame(10, $result['state']['entities'][10]['health']);
        $this->assertNotContains('monsterMove', array_column($result['events'], 'type'));
        $this->assertNotContains('monsterAttack', array_column($result['events'], 'type'));
    }

    public function testThirdBossPhaseDefeatWinsGame(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['bosses'] = $bosses;
        $state['entities'][30] = ['id' => 30, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 3, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 30], $state, $this->powers);

        $this->assertTrue($result['state']['game_won']);
        $this->assertSame('dead', $result['state']['entities'][30]['state']);
        $this->assertSame('gameWon', $result['events'][2]['type']);
    }

    public function testThirdBossPhaseDefeatWinsGameEvenWithActiveMinions(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';
        $state = $this->state;
        unset($state['entities'][20], $state['entities'][21], $state['entities'][22], $state['entities'][23]);
        $state['bosses'] = $bosses;
        $state['entities'][30] = ['id' => 30, 'type' => 'boss', 'boss_key' => 'slasher', 'phase' => 3, 'monster_size' => 'boss', 'tile_id' => 2, 'health' => 1, 'state' => 'active'];
        $state['entities'][31] = ['id' => 31, 'type' => 'monster', 'type_arg' => 1, 'monster_size' => 'small', 'tile_id' => 5, 'health' => 1, 'state' => 'active'];

        $result = HNS_PowerResolver::resolve('melee_chebyshev_1dmg', 10, ['target_entity_id' => 30], $state, $this->powers);

        $this->assertTrue($result['state']['game_won']);
        $this->assertTrue(HNS_GameEngine::isLevelCleared($result['state']));
        $this->assertSame('active', $result['state']['entities'][31]['state']);
        $this->assertSame('gameWon', $result['events'][2]['type']);
    }
}
