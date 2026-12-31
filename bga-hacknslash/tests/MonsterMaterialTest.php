<?php

use PHPUnit\Framework\TestCase;

final class MonsterMaterialTest extends TestCase
{
    public function testEveryMonsterHasRequiredFieldsForEngines(): void
    {
        include dirname(__DIR__) . '/modules/material/monsters.inc.php';

        $this->assertNotEmpty($monsters);

        foreach ($monsters as $id => $monster) {
            $this->assertIsInt($id, "Monster ID must be integer");
            $this->assertIsString($monster['name'] ?? null, "Monster $id missing name");
            $this->assertIsInt($monster['health'] ?? null, "Monster $id missing health");
            $this->assertGreaterThanOrEqual(0, $monster['health'], "Monster $id has negative health");
            $this->assertIsInt($monster['move'] ?? null, "Monster $id missing move");
            $this->assertGreaterThanOrEqual(0, $monster['move'], "Monster $id has negative move");
            $this->assertContains($monster['move_metric'] ?? null, ['orthogonal', 'chebyshev'], "Monster $id has invalid move_metric");
            $this->assertIsInt($monster['damage'] ?? null, "Monster $id missing damage");
            $this->assertGreaterThanOrEqual(0, $monster['damage'], "Monster $id has negative damage");
            $this->assertContains($monster['size'] ?? null, ['small', 'big'], "Monster $id has invalid size");
            $this->assertIsBool($monster['can_attack'] ?? null, "Monster $id missing can_attack");
            $this->assertIsBool($monster['can_move'] ?? null, "Monster $id missing can_move");

            if (isset($monster['range_metric'])) {
                $this->assertContains($monster['range_metric'], ['orthogonal', 'chebyshev', 'front_arc'], "Monster $id has invalid range_metric");
            }

            if (isset($monster['effect'])) {
                $this->assertContains($monster['effect'], ['slime', 'explode', 'charge', 'front_arc', 'summon_then_flee'], "Monster $id has unknown effect");
            }

            if (isset($monster['on_death'])) {
                $this->assertContains($monster['on_death'], ['explode'], "Monster $id has unknown on_death trigger");
            }

            if (isset($monster['min_range'])) {
                $this->assertIsInt($monster['min_range']);
                $this->assertGreaterThanOrEqual(0, $monster['min_range'], "Monster $id has negative min_range");
            }

            if (isset($monster['summon_monster_id'])) {
                $this->assertIsInt($monster['summon_monster_id'], "Monster $id has invalid summon_monster_id");
            }
        }
    }
}
