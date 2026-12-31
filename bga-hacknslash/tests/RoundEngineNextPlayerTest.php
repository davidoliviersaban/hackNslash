<?php

require_once dirname(__DIR__) . '/modules/HNS_RoundEngine.php';

use PHPUnit\Framework\TestCase;

final class RoundEngineNextPlayerTest extends TestCase
{
    public function testNoNextPlayerOnceEveryHeroHasSpentTheirActions(): void
    {
        $state = [
            'players' => [
                1 => ['free_move_available' => false, 'main_action_available' => false],
                2 => ['free_move_available' => false, 'main_action_available' => false],
            ],
        ];

        $this->assertNull(HNS_RoundEngine::nextPlayerWithActions($state, 1));
    }
}
