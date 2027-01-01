<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/support/GameHarness.php';

final class ShadowTest extends TestCase
{
    public function testDisabledByDefault(): void
    {
        $g = GameHarness::start()->actingAs(1001);
        self::assertNull($g->datas()['shadow']);
        self::assertArrayNotHasKey('table', $g->stats);
        $this->expectException(BgaUserException::class);
        $g->actFrenzy();
    }

    public function testAllThreeTemptationsAndCooldown(): void
    {
        $g = GameHarness::start([1001,1002], [103=>2])->actingAs(1001);
        $g->shadowDice = [6,5,4];
        $id = $g->arena(['Hm...', '.....', '....H'], 8)['monsters'][0];
        $attack = $g->powerId(1001,'attack');
        $g->actPlayCard($attack, ['target_entity_id'=>$id]);
        self::assertContains(1001, $g->activePlayers());
        $g->actFrenzy();
        $g->actPlayCard($attack, ['target_entity_id'=>$id, 'violence'=>1, 'impatience'=>1]);
        self::assertSame(5,(int)$g->entity($id)['health']);
        self::assertSame(2,$g->powerCooldown($attack));
        self::assertSame(3,$g->datas()['shadow']['points']);
        self::assertCount(3,$g->datas()['shadow']['used'][1001]);
        self::assertSame([1002],$g->activePlayers());
        $g->shadowDice = [3];
        $g->actingAs(1002)->actFrenzy();
        self::assertSame(4,$g->datas()['shadow']['points']);
        self::assertSame('gameEnd',$g->stateName());
        self::assertSame([
            'shadow_gained'=>4, 'temptation_violence'=>1, 'temptation_impatience'=>1, 'temptation_frenzy'=>2,
            'purifications'=>0, 'shadow_purified'=>0, 'shadow_final'=>4, 'shadow_defeat'=>1,
        ], $g->stats['table']);
    }

    public function testFrenzyCannotBeRepeated(): void
    {
        $g = GameHarness::start([1001], [103=>2])->actingAs(1001);
        $g->actFrenzy();
        self::assertSame(3,(int)$g->player(1001)['action_points']);
        $this->expectException(BgaUserException::class);
        $g->actFrenzy();
    }

    public function testPurifyAndReset(): void
    {
        $g = GameHarness::start([1001],[103=>2])->actingAs(1001);
        $g->shadowDice = [6,5];
        $id = $g->arena(['Hm...', '.....', '.....'],2)['monsters'][0];
        $g->actFrenzy();
        $g->actPlayCard($g->powerId(1001,'attack'),['target_entity_id'=>$id,'violence'=>1]);
        self::assertContains('afterKill',$g->notificationTypes());
        self::assertSame('upgradeReward',$g->stateName());
        $g->actSkipReward();
        $shadow = $g->datas()['shadow'];
        self::assertSame(0,$shadow['points']);
        self::assertSame(2,$shadow['total']);
        self::assertSame([],$shadow['used']);
        self::assertSame(1,$g->stats['table']['purifications']);
        self::assertSame(2,$g->stats['table']['shadow_purified']);
    }

    public function testFourthShadowOverridesBossKill(): void
    {
        $g = GameHarness::start([1001], [103=>2])->actingAs(1001);
        $g->setLevel(HNS_BOSS_LEVEL);
        $id = $g->arena(['Hm...', '.....', '.....'], 2)['monsters'][0];
        $g->DbQuery("UPDATE entity SET entity_type='boss', entity_boss_key='slasher', entity_phase=3 WHERE entity_id=$id");
        $g->DbQuery("UPDATE global_var SET var_value='{\"points\":3,\"total\":3,\"used\":[],\"passed\":[]}' WHERE var_name='shadow'");
        $g->shadowDice = [3];
        $g->actPlayCard($g->powerId(1001, 'attack'), ['violence'=>1, 'target_entity_id'=>$id]);
        self::assertSame('gameEnd', $g->stateName());
        self::assertNotContains('gameWon', $g->notificationTypes());
        self::assertContains('gameLost', $g->notificationTypes());
        self::assertSame(0, (int)$g->player(1001)['score']);
    }

    public function testPassingDoesNotReopenWhenPartnerUsesFrenzy(): void
    {
        $g = GameHarness::start([1001,1002], [103=>2]);
        $g->actingAs(1001)->actEndTurn();
        $g->actingAs(1002)->actFrenzy();
        self::assertSame([1002], $g->activePlayers());
    }

    public function testAreaBonusAppliesOnceAndInvalidActionDoesNotRoll(): void
    {
        $g = GameHarness::start([1001], [103=>2])->actingAs(1001);
        $targets = $g->arena(['Hmm..','.....','.....'], 5)['monsters'];
        $g->bonus_cards['attack']['effect'] = 'area_attack';
        $g->bonus_cards['attack']['area'] = [0,1];
        $g->shadowDice = [5];
        $attack = $g->powerId(1001, 'attack');
        try {
            $g->actPlayCard($attack, ['violence'=>1,'target_tile_id'=>$g->tileAt(4,0)]);
            self::fail('Out-of-range attack accepted');
        } catch (BgaUserException) {
            self::assertSame([5], $g->shadowDice);
        }
        $g->actPlayCard($attack, ['violence'=>1,'target_tile_id'=>$g->tileAt(1,0)]);
        $hp = array_map(fn($id)=>(int)$g->entity($id)['health'], $targets);
        sort($hp);
        self::assertSame([3,4], $hp);
        self::assertSame(0, $g->datas()['shadow']['points']);
        self::assertSame(1, $g->datas()['shadow']['total']);
    }

    public function testNextRoomGetsOneExtraIndividualPerPoint(): void
    {
        $g = GameHarness::start([1001], [103=>2])->actingAs(1001);
        $g->monsters = [1=>$g->monsters[1], 2=>$g->monsters[1]];
        $id = $g->arena(['Hm...', '.....', '.....'], 2)['monsters'][0];
        $g->shadowDice = [6,5];
        $g->actFrenzy();
        $g->actPlayCard($g->powerId(1001,'attack'), ['violence'=>1,'target_entity_id'=>$id]);
        $g->actChooseReward('replace', 1, $g->datas()['reward_offer'][0]);
        $entities = $g->datas()['entities'];
        $enemies = array_filter($entities, fn($e)=>$e['type']==='monster');
        self::assertCount(6, $enemies);
        self::assertCount(4, array_unique(array_column($enemies, 'tile_id')));
        self::assertCount(5, array_unique(array_column($entities, 'tile_id')));
    }
}
