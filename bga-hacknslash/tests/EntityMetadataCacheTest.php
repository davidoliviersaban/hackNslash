<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/GameHarness.php';

final class EntityMetadataCacheTest extends TestCase
{
    public function testHealthReadAfterAPersistIsTheNewHealth(): void
    {
        $game = GameHarness::start();
        $placed = $game->arena(['Hm.', '...', '..H'], 3);
        $monsterId = $placed['monsters'][0];

        $readHealthAfterDamage = function () use ($monsterId): int {
            $this->entityHealthForEntityId($monsterId);
            $state = $this->loadEngineState();
            $state['entities'][$monsterId]['health'] = 1;
            $this->persistEngineState($state);

            return $this->entityHealthForEntityId($monsterId);
        };

        $this->assertSame(1, Closure::bind($readHealthAfterDamage, $game, Hacknslash::class)());
    }
}
