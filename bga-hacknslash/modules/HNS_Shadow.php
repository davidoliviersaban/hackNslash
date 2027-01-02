<?php

trait HNS_Shadow
{
    private function shadowState(): ?array
    {
        $json = $this->getUniqueValueFromDB("SELECT var_value FROM global_var WHERE var_name = 'shadow'");
        return $json ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : null;
    }

    private function saveShadow(array $state, string $message = '', array $args = []): void
    {
        $json = $this->hns_sql_escape(json_encode($state, JSON_THROW_ON_ERROR));
        $this->DbQuery("REPLACE INTO global_var (var_name, var_value) VALUES ('shadow', '$json')");
        $this->notifyAllPlayers('shadowChanged', $message, ['shadow'=>$state] + $args);
    }

    private function resetTemptations(): void
    {
        $state = $this->shadowState();
        if ($state !== null) {
            $state['used'] = $state['passed'] = [];
            $this->saveShadow($state);
        }
    }

    private function canUseTemptation(?array $state, int $player, string $key): bool
    {
        return $state !== null && $state['points'] < 4 && empty($state['passed'][$player])
            && !in_array($key, $state['used'][$player] ?? [], true);
    }

    protected function shadowDie(): int
    {
        return random_int(1, 6);
    }

    private function rollTemptations(int $player, array $keys): bool
    {
        $state = $this->shadowState();
        foreach ($keys as $key) {
            if (!$this->canUseTemptation($state, $player, $key)) {
                throw new BgaUserException(clienttranslate('This temptation is unavailable.'));
            }
            $die = $this->shadowDie();
            $state['used'][$player][] = $key;
            $state['total']++;
            $this->safeIncStat(1, 'temptation_' . $key);
            if ($die >= 6 - $state['points']) {
                $state['points']++;
                $this->safeIncStat(1, 'shadow_gained');
            }
            $this->saveShadow($state, clienttranslate('${player_name} - ${temptation} - D6 = ${die} - Shadow ${points}/4'), [
                'player_name'=>$this->getPlayerNameById($player), 'player_id'=>$player,
                'temptation'=>match ($key) {
                    'violence'=>clienttranslate('Violence'),
                    'impatience'=>clienttranslate('Impatience'),
                    'frenzy'=>clienttranslate('Frenzy'),
                },
                'i18n'=>['temptation'], 'die'=>$die, 'points'=>$state['points'],
            ]);
            if ($state['points'] === 4) {
                return true;
            }
        }
        return false;
    }

    private function shadowDefeat(): void
    {
        $this->notifyAllPlayers('gameLost', clienttranslate('The party reaches 4 Shadow and loses.'), []);
        $this->safeSetStat(1, 'shadow_defeat');
        $this->recordCooperativeDefeat();
        $this->gamestate->nextState('gameEnd');
    }

    public function actFrenzy(): void
    {
        $this->checkAction('actFrenzy');
        $player = (int) $this->getCurrentPlayerId();
        if ($this->rollTemptations($player, ['frenzy'])) {
            $this->shadowDefeat();
            return;
        }
        $this->DbQuery("UPDATE player SET player_action_points = player_action_points + 1, player_main_action_available = 1 WHERE player_id = $player");
        $this->invalidateEngineStateCache();
        $this->notifyPlayerActionState($player, 0, 0);
        $this->gamestate->nextState('continueTurn');
    }

    private function addShadowReinforcements(array &$room, int $count): void
    {
        if (!$count || $room['is_boss_level']) {
            return;
        }
        $small = [];
        $occupied = [];
        foreach ($room['entities'] as $entity) {
            $occupied[$entity['tile_id']] = true;
            if ($entity['monster_size'] === 'small') {
                $small[$entity['slot']] = $entity;
            }
        }
        // A room with only large creatures has no small group to copy.
        if (!$small) {
            $start = $room['layout']['monster_starts'][0];
            foreach ($room['tiles'] as $tile) {
                if ($tile['x'] == $start['x'] && $tile['y'] == $start['y']) {
                    $small[1] = [
                        'slot' => 1, 'type' => 'monster', 'type_arg' => 1,
                        'monster_size' => 'small', 'health' => $this->monsters[1]['health'],
                        'tile_id' => $tile['id'], 'has_shield' => in_array('shielded', $room['level_monster_abilities'], true),
                    ];
                    break;
                }
            }
        }
        if (!$small) {
            return;
        }
        ksort($small);
        $small = array_values($small);
        $floors = array_filter($room['tiles'], static fn($t) => $t['type'] === 'floor' && !isset($occupied[$t['id']]));
        foreach ($room['tiles'] as $entry) {
            if ($entry['type'] === 'entry') {
                $floors = array_filter($floors, static fn($t) => abs($t['x']-$entry['x']) > 1 || abs($t['y']-$entry['y']) > 1);
            }
        }
        for ($i = 0; $i < $count && $floors; $i++) {
            $copy = $small[$i % count($small)];
            $origin = $room['tiles'][$copy['tile_id']];
            $distances = array_map(static fn($t) => abs($origin['x']-$t['x']) + abs($origin['y']-$t['y']), $floors);
            $tile = array_search(min($distances), $distances, true);
            unset($floors[$tile]);
            $copy['tile_id'] = $tile;
            $copy['id'] = HNS_GameEngine::nextEntityId($room['entities']);
            $room['entities'][$copy['id']] = $copy;
        }
    }
}
