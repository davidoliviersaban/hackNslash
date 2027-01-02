<?php

trait HNS_Stats
{
    private ?string $difficultyKeyCache = null;
    private ?string $scenarioKeyCache = null;
    private ?array $entityMetadataCache = null;

    /** @param array<int|string, mixed> $playerIds */
    private function initPlayerStats(array $playerIds): void
    {
        foreach ($playerIds as $playerId) {
            foreach ($this->playerStatNames() as $statName) {
                $this->safeInitStat($statName, (int) $playerId);
            }
        }
    }

    /** @return array<int, string> */
    private function playerStatNames(): array
    {
        return [
            'powers_taken',
            'powers_played',
            'damage_taken',
            'damage_dealt',
            'monsters_killed',
            'victories',
            'defeats',
            'turns_played',
            'dungeon_victories',
            'dungeon_defeats',
            'boss_fight_victories',
            'boss_fight_defeats',
            'easy_victories',
            'easy_defeats',
            'normal_victories',
            'normal_defeats',
            'hard_victories',
            'hard_defeats',
            'hardcore_victories',
            'hardcore_defeats',
            'solo_victories',
            'solo_defeats',
            'duo_victories',
            'duo_defeats',
            'current_win_streak',
            'best_win_streak',
            ...array_map(static fn (string $powerKey): string => 'power_taken_' . $powerKey, $this->takablePowerStatKeys()),
            ...array_map(static fn (string $powerKey): string => 'power_played_' . $powerKey, $this->powerStatKeys()),
        ];
    }

    /** @return array<int, string> */
    private function takablePowerStatKeys(): array
    {
        return array_values(array_diff($this->powerStatKeys(), ['attack', 'strike']));
    }

    /** @return array<int, string> */
    private function powerStatKeys(): array
    {
        return array_keys($this->bonus_cards);
    }

    private function initShadowStats(): void
    {
        foreach (self::SHADOW_TABLE_STATS as $statName) {
            $this->safeInitStat($statName);
        }
    }

    private const SHADOW_TABLE_STATS = [
        'shadow_gained', 'temptation_violence', 'temptation_impatience', 'temptation_frenzy',
        'purifications', 'shadow_purified', 'shadow_final', 'shadow_defeat',
    ];

    private function recordShadowOutcome(): void
    {
        $shadow = $this->shadowState();
        if ($shadow !== null) {
            $this->safeSetStat((int) $shadow['points'], 'shadow_final');
        }
    }

    private function safeInitStat(string $statName, ?int $playerId = null): void
    {
        try {
            $this->initStat($playerId === null ? 'table' : 'player', $statName, 0, $playerId);
        } catch (Throwable $e) {
            if (strpos($e->getMessage(), 'Unknown statistic id') === false) {
                throw $e;
            }
        }
    }

    private function safeIncStat(int $value, string $statName, ?int $playerId = null): void
    {
        if ($value <= 0) {
            return;
        }

        try {
            $this->incStat($value, $statName, $playerId);
        } catch (Throwable $e) {
            if (strpos($e->getMessage(), 'Unknown statistic id') === false) {
                throw $e;
            }
        }
    }

    private function safeSetStat(int $value, string $statName, ?int $playerId = null): void
    {
        try {
            $this->setStat($value, $statName, $playerId);
        } catch (Throwable $e) {
            if (strpos($e->getMessage(), 'Unknown statistic id') === false) {
                throw $e;
            }
        }
    }

    /** @param array<int, array<string, mixed>> $events */
    private function recordHeroPowerStats(int $playerId, string $powerKey, array $events): void
    {
        $this->safeIncStat(1, 'powers_played', $playerId);
        $this->recordPowerHistory($playerId, $powerKey, 'played');

        foreach ($events as $event) {
            $type = (string) ($event['type'] ?? '');
            if ($type === 'entityDamaged') {
                $this->recordDamageDealtEvent($event);
                $this->recordDamageTakenEvent($event);
            } elseif ($type === 'afterKill') {
                $this->recordMonsterKilledEvent($event);
            }
        }
    }

    /** @param array<int, array<string, mixed>> $events */
    private function recordDamageTakenStats(array $events): void
    {
        foreach ($events as $event) {
            $type = (string) ($event['type'] ?? '');
            if (in_array($type, ['entityDamaged', 'monsterAttack', 'monsterCharge', 'trapDamage', 'spikyDamage'], true)) {
                $this->recordDamageTakenEvent($event);
            } elseif ($type === 'monsterFrontArc' || $type === 'monsterExplode') {
                $this->recordMultiTargetDamageTakenEvent($event);
            }
        }
    }

    private function recordCooperativeDefeat(): void
    {
        $this->recordFinalCombo('loss');
        foreach ($this->getCollectionFromDb('SELECT player_id id FROM player') as $player) {
            $this->safeIncStat(1, 'defeats', (int) $player['id']);
        }
    }

    private function recordFinalCombo(string $outcome): void
    {
        if ((int) $this->getUniqueValueFromDB('SELECT COUNT(*) FROM final_combo') > 0) {
            return;
        }

        $snapshot = $this->currentFinalComboSnapshot($outcome);
        $bossKey = $this->hns_sql_nullable_string($snapshot['boss_key']);
        $safeOutcome = $this->hns_sql_escape($outcome);
        $safeScenario = $this->hns_sql_escape($snapshot['scenario']);
        $safeDifficulty = $this->hns_sql_escape($snapshot['difficulty']);
        $safeComboKey = $this->hns_sql_escape($snapshot['combo_key']);
        $safeComboJson = $this->hns_sql_escape((string) json_encode($snapshot['players']));
        $playerCount = (int) $snapshot['player_count'];

        $this->DbQuery("INSERT INTO final_combo (scenario, difficulty, player_count, boss_key, outcome, combo_key, combo_json) VALUES ('$safeScenario', '$safeDifficulty', $playerCount, $bossKey, '$safeOutcome', '$safeComboKey', '$safeComboJson')");
        $this->recordShadowOutcome();
        $this->recordWinStreak($snapshot['scenario'], $snapshot['difficulty'], $playerCount, $outcome);
        $this->recordContextualOutcomeStats($snapshot['scenario'], $snapshot['difficulty'], $playerCount, $outcome);
    }

    /**
     * @return array{scenario:string, difficulty:string, player_count:int, boss_key:?string, combo_key:string, players:array<int, array{player_id:int, powers:list<string>}>, outcome:string}
     */
    private function currentFinalComboSnapshot(string $outcome): array
    {
        $players = [];
        $comboPowers = [];
        foreach ($this->getCollectionFromDb('SELECT player_id id FROM player ORDER BY player_id') as $player) {
            $playerId = (int) $player['id'];
            $powers = array_values(array_map(
                static fn (array $row): string => (string) $row['power_key'],
                $this->getObjectListFromDB("SELECT power_key FROM player_power WHERE player_id = $playerId ORDER BY power_slot")
            ));
            sort($powers);
            $players[] = ['player_id' => $playerId, 'powers' => $powers];
            array_push($comboPowers, ...$powers);
        }
        sort($comboPowers);

        return [
            'scenario' => $this->currentScenarioKey(),
            'difficulty' => $this->currentDifficultyKey(),
            'player_count' => count($players),
            'boss_key' => $this->currentBossKey(),
            'combo_key' => implode('+', $comboPowers),
            'players' => $players,
            'outcome' => $outcome,
        ];
    }

    private function currentBossKey(): ?string
    {
        $bossKey = $this->getUniqueValueFromDB("SELECT entity_boss_key FROM entity WHERE entity_type = 'boss' ORDER BY entity_id DESC LIMIT 1");

        return is_string($bossKey) && $bossKey !== '' ? $bossKey : null;
    }

    private function recordWinStreak(string $scenario, string $difficulty, int $playerCount, string $outcome): void
    {
        $safeScenario = $this->hns_sql_escape($scenario);
        $safeDifficulty = $this->hns_sql_escape($difficulty);

        $current = (int) $this->getUniqueValueFromDB("SELECT current_streak FROM win_streak WHERE scenario = '$safeScenario' AND difficulty = '$safeDifficulty' AND player_count = $playerCount LIMIT 1");
        $best = (int) $this->getUniqueValueFromDB("SELECT best_streak FROM win_streak WHERE scenario = '$safeScenario' AND difficulty = '$safeDifficulty' AND player_count = $playerCount LIMIT 1");
        $current = $outcome === 'win' ? $current + 1 : 0;
        $best = max($best, $current);

        $this->DbQuery("REPLACE INTO win_streak (scenario, difficulty, player_count, current_streak, best_streak) VALUES ('$safeScenario', '$safeDifficulty', $playerCount, $current, $best)");
        foreach ($this->getCollectionFromDb('SELECT player_id id FROM player') as $player) {
            $playerId = (int) $player['id'];
            $this->safeSetStat($current, 'current_win_streak', $playerId);
            $this->safeSetStat($best, 'best_win_streak', $playerId);
        }
    }

    private function recordContextualOutcomeStats(string $scenario, string $difficulty, int $playerCount, string $outcome): void
    {
        $suffix = $outcome === 'win' ? 'victories' : 'defeats';
        $playerCountPrefix = $playerCount >= 2 ? 'duo' : 'solo';
        $statNames = [
            $scenario . '_' . $suffix,
            $difficulty . '_' . $suffix,
            $playerCountPrefix . '_' . $suffix,
        ];

        foreach ($this->getCollectionFromDb('SELECT player_id id FROM player') as $player) {
            foreach ($statNames as $statName) {
                $this->safeIncStat(1, $statName, (int) $player['id']);
            }
        }
    }

    private function recordPowerHistory(int $playerId, string $powerKey, string $eventType): void
    {
        $safeScenario = $this->hns_sql_escape($this->currentScenarioKey());
        $safeDifficulty = $this->hns_sql_escape($this->currentDifficultyKey());
        $safePowerKey = $this->hns_sql_escape($powerKey);
        $safeEventType = $this->hns_sql_escape($eventType);

        $this->DbQuery("INSERT INTO power_history (player_id, scenario, difficulty, power_key, event_type) VALUES ($playerId, '$safeScenario', '$safeDifficulty', '$safePowerKey', '$safeEventType')");
        if ($eventType !== 'taken' || in_array($powerKey, $this->takablePowerStatKeys(), true)) {
            $this->safeIncStat(1, 'power_' . $eventType . '_' . $powerKey, $playerId);
        }
    }

    private function currentScenarioKey(): string
    {
        if ($this->scenarioKeyCache === null) {
            $value = $this->getUniqueValueFromDB("SELECT var_value FROM global_var WHERE var_name = 'scenario'");
            $this->scenarioKeyCache = is_string($value) && $value !== '' ? $value : $this->scenarioKey(HNS_SCENARIO_DUNGEON);
        }
        return $this->scenarioKeyCache;
    }

    private function currentDifficultyKey(): string
    {
        if ($this->difficultyKeyCache === null) {
            $value = $this->getUniqueValueFromDB("SELECT var_value FROM global_var WHERE var_name = 'difficulty'");
            if (!is_string($value) || $value === '') {
                return $this->difficultyKey(HNS_DIFFICULTY_NORMAL);
            }
            $this->difficultyKeyCache = $value;
        }

        return $this->difficultyKeyCache;
    }

    private function scenarioKey(int $scenario): string
    {
        return $scenario === HNS_SCENARIO_BOSS_FIGHT ? 'boss_fight' : 'dungeon';
    }

    private function difficultyKey(int $difficulty): string
    {
        return match ($difficulty) {
            HNS_DIFFICULTY_EASY => 'easy',
            HNS_DIFFICULTY_HARD => 'hard',
            HNS_DIFFICULTY_HARDCORE => 'hardcore',
            default => 'normal',
        };
    }

    /** @param array<string, mixed> $event */
    private function recordDamageDealtEvent(array $event): void
    {
        $sourcePlayerId = $this->heroOwnerForEntityId((int) ($event['source_entity_id'] ?? 0));
        if ($sourcePlayerId === null || !$this->isEnemyEntityId((int) ($event['target_entity_id'] ?? 0))) {
            return;
        }

        $this->safeIncStat(max(0, (int) ($event['damage'] ?? 0)), 'damage_dealt', $sourcePlayerId);
    }

    /** @param array<string, mixed> $event */
    private function recordDamageTakenEvent(array $event): void
    {
        $targetPlayerId = $this->heroOwnerForEntityId((int) ($event['target_entity_id'] ?? 0));
        if ($targetPlayerId === null) {
            return;
        }

        $this->safeIncStat(max(0, (int) ($event['damage'] ?? 0)), 'damage_taken', $targetPlayerId);
    }

    /** @param array<string, mixed> $event */
    private function recordMultiTargetDamageTakenEvent(array $event): void
    {
        $damage = max(0, (int) ($event['damage'] ?? 0));
        if ($damage === 0 || !is_array($event['target_entity_ids'] ?? null)) {
            return;
        }

        foreach ($event['target_entity_ids'] as $targetEntityId) {
            $targetPlayerId = $this->heroOwnerForEntityId((int) $targetEntityId);
            if ($targetPlayerId !== null) {
                $this->safeIncStat($damage, 'damage_taken', $targetPlayerId);
            }
        }
    }

    /** @param array<string, mixed> $event */
    private function recordMonsterKilledEvent(array $event): void
    {
        $sourcePlayerId = $this->heroOwnerForEntityId((int) ($event['source_entity_id'] ?? 0));
        if ($sourcePlayerId === null || !$this->isMonsterEntityId((int) ($event['target_entity_id'] ?? 0))) {
            return;
        }

        $this->safeIncStat(1, 'monsters_killed', $sourcePlayerId);
    }

    /** @return array<int, array{type: string, owner: ?int, health: int}> */
    private function loadEntityMetadata(): array
    {
        if ($this->entityMetadataCache === null) {
            $rows = $this->getObjectListFromDB("SELECT entity_id id, entity_type type, entity_owner owner, entity_health health FROM entity");
            $map = [];
            foreach ($rows as $row) {
                $map[(int) $row['id']] = [
                    'type' => (string) $row['type'],
                    'owner' => isset($row['owner']) && $row['owner'] !== null ? (int) $row['owner'] : null,
                    'health' => (int) $row['health'],
                ];
            }
            $this->entityMetadataCache = $map;
        }
        return $this->entityMetadataCache;
    }

    private function forgetEntityMetadata(): void
    {
        $this->entityMetadataCache = null;
    }

    private function heroOwnerForEntityId(int $entityId): ?int
    {
        if ($entityId <= 0) {
            return null;
        }

        $metadata = $this->loadEntityMetadata();
        if (isset($metadata[$entityId]) && $metadata[$entityId]['type'] === 'hero') {
            return $metadata[$entityId]['owner'];
        }
        return null;
    }

    private function isEnemyEntityId(int $entityId): bool
    {
        if ($entityId <= 0) {
            return false;
        }
        $metadata = $this->loadEntityMetadata();
        return isset($metadata[$entityId]) && in_array($metadata[$entityId]['type'], ['monster', 'boss'], true);
    }

    private function isMonsterEntityId(int $entityId): bool
    {
        if ($entityId <= 0) {
            return false;
        }
        $metadata = $this->loadEntityMetadata();
        return isset($metadata[$entityId]) && $metadata[$entityId]['type'] === 'monster';
    }
}
