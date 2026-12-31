<?php

use PHPUnit\Framework\TestCase;

final class BossMaterialTest extends TestCase
{
    public function testEveryBossHasPhasesWithRequiredFieldsForEngines(): void
    {
        include dirname(__DIR__) . '/modules/material/bosses.inc.php';

        $this->assertNotEmpty($bosses);

        foreach ($bosses as $key => $boss) {
            $this->assertIsString($key, "Boss key must be string");
            $this->assertIsString($boss['name'] ?? null, "Boss $key missing name");
            $this->assertIsArray($boss['phases'] ?? null, "Boss $key missing phases");
            $this->assertNotEmpty($boss['phases'], "Boss $key has no phases");

            foreach ($boss['phases'] as $phaseNum => $phase) {
                $this->assertIsInt($phaseNum, "Boss $key phase key must be integer");
                $this->assertIsInt($phase['health'] ?? null, "Boss $key phase $phaseNum missing health");
                $this->assertGreaterThan(0, $phase['health'], "Boss $key phase $phaseNum has non-positive health");
                $this->assertIsInt($phase['move'] ?? null, "Boss $key phase $phaseNum missing move");
                $this->assertGreaterThanOrEqual(0, $phase['move'], "Boss $key phase $phaseNum has negative move");
                $this->assertContains($phase['move_metric'] ?? null, ['orthogonal', 'chebyshev'], "Boss $key phase $phaseNum has invalid move_metric");
                $this->assertSame('boss', $phase['size'] ?? null, "Boss $key phase $phaseNum must have size 'boss'");
                $this->assertIsBool($phase['can_attack'] ?? null, "Boss $key phase $phaseNum missing can_attack");
                $this->assertIsBool($phase['can_move'] ?? null, "Boss $key phase $phaseNum missing can_move");

                if (isset($phase['pre_actions'])) {
                    $this->assertIsArray($phase['pre_actions'], "Boss $key phase $phaseNum pre_actions must be array");
                    foreach ($phase['pre_actions'] as $action) {
                        $this->assertIsArray($action, "Boss $key phase $phaseNum pre_action must be array");
                        $this->assertContains($action['type'] ?? null, ['spawn_minions', 'grant_shield', 'charge'], "Boss $key phase $phaseNum has unknown pre_action type");

                        if ($action['type'] === 'spawn_minions') {
                            $this->assertIsInt($action['count'] ?? null, "Boss $key phase $phaseNum spawn_minions missing count");
                            $this->assertIsArray($action['monster_ids'] ?? null, "Boss $key phase $phaseNum spawn_minions missing monster_ids");
                        }
                    }
                }

                if (isset($phase['effect'])) {
                    $this->assertContains($phase['effect'], ['move_area_attack'], "Boss $key phase $phaseNum has unknown effect");
                }
            }
        }
    }
}
