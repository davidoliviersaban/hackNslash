<?php

use PHPUnit\Framework\TestCase;

final class GameinfosTest extends TestCase
{
    public function testPublicationMetadataIdentifiesTheSelfPublishedGame(): void
    {
        include dirname(__DIR__) . '/gameinfos.inc.php';

        $this->assertSame('HackNSlash', $gameinfos['game_name']);
        $this->assertSame('David-Olivier Saban (Self-published)', $gameinfos['publisher']);
        $this->assertSame(4, $gameinfos['publisher_bgg_id']);
        $this->assertNotSame(999999, $gameinfos['bgg_id'] ?? null);
    }

    public function testFirstPlayableScopeIsOneOrTwoPlayerCooperativeMode(): void
    {
        include dirname(__DIR__) . '/gameinfos.inc.php';

        $this->assertSame([1, 2], $gameinfos['players']);
        $this->assertSame(2, $gameinfos['suggest_player_number']);
        $this->assertSame(1, $gameinfos['is_coop']);
        $this->assertTrue($gameinfos['solo_mode_ranked']);
    }
}
