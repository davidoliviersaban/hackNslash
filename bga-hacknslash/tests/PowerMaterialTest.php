<?php

require_once dirname(__DIR__) . '/modules/HNS_PowerResolver.php';

use PHPUnit\Framework\TestCase;

final class PowerMaterialTest extends TestCase
{
    public function testEveryPowerHasValidEffect(): void
    {
        include dirname(__DIR__) . '/modules/material/bonus_cards.inc.php';

        foreach ($bonus_cards as $key => $power) {
            $this->assertContains(
                $power['effect'] ?? null,
                HNS_PowerResolver::supportedEffects(),
                "Power $key has invalid effect"
            );
        }
    }

    public function testEveryUpgradePathPointsToExistingPower(): void
    {
        include dirname(__DIR__) . '/modules/material/bonus_cards.inc.php';

        foreach ($bonus_cards as $key => $power) {
            $upgradesTo = $power['upgrades_to'] ?? null;
            if ($upgradesTo !== null) {
                $this->assertArrayHasKey(
                    $upgradesTo,
                    $bonus_cards,
                    "Power $key upgrades to non-existent power $upgradesTo"
                );
            }
        }
    }
}
