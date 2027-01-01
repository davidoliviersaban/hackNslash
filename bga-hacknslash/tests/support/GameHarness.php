<?php

require_once dirname(__DIR__) . '/framework-stubs.php';
require_once dirname(__DIR__, 2) . '/hacknslash.game.php';

final class GameHarness extends Hacknslash
{
    public array $shadowDice = [];

    protected function shadowDie(): int
    {
        return array_shift($this->shadowDice) ?? parent::shadowDie();
    }

    public const MONSTER = 1;

    public static function start(array $playerIds = [1001, 1002], array $options = []): self
    {
        $game = new self();
        $game->bonus_cards = require dirname(__DIR__) . '/fixtures/powers.php';
        $game->monsters = require dirname(__DIR__) . '/fixtures/monsters.php';
        $game->bosses = require dirname(__DIR__) . '/fixtures/bosses.php';
        $game->rooms = require dirname(__DIR__) . '/fixtures/rooms.php';
        $players = [];
        foreach ($playerIds as $playerId) {
            $players[$playerId] = ['player_name' => "Player$playerId", 'player_canal' => '', 'player_avatar' => ''];
        }
        $firstState = $game->setupNewGame($players, $options);
        $game->gamestate->jumpTo($firstState);

        return $game;
    }

    public function actingAs(int $playerId): self
    {
        $this->currentPlayerId = $playerId;

        return $this;
    }

    public function datas(): array
    {
        return $this->getAllDatas();
    }

    public function stateName(): string
    {
        return $this->gamestate->stateName();
    }

    public function activePlayers(): array
    {
        $players = $this->gamestate->getActivePlayerList();
        sort($players);

        return $players;
    }

    public function level(): int
    {
        return $this->getGameStateValue('current_level');
    }

    public function arena(array $rows, int $monsterHealth = 1): array
    {
        $level = $this->level();
        $this->DbQuery("DELETE FROM entity WHERE entity_type IN ('monster', 'boss')");
        $this->DbQuery("DELETE FROM tile WHERE tile_level = $level");
        $this->tilesByLevel = [];
        $heroIds = array_map('intval', array_keys($this->getCollectionFromDb("SELECT entity_id FROM entity WHERE entity_type = 'hero' ORDER BY entity_owner")));
        $placed = ['heroes' => [], 'monsters' => []];
        foreach ($rows as $y => $row) {
            foreach (str_split($row) as $x => $cell) {
                $type = ['#' => 'wall', '^' => 'spikes', 'S' => 'spikes'][$cell] ?? 'floor';
                $this->DbQuery("INSERT INTO tile (tile_x, tile_y, tile_type, tile_state, tile_level) VALUES ($x, $y, '$type', 'revealed', $level)");
                $tileId = $this->tileAt($x, $y);
                if ($cell === 'H' || $cell === 'S') {
                    $heroId = array_shift($heroIds);
                    $this->DbQuery("UPDATE entity SET entity_tile_id = $tileId WHERE entity_id = $heroId");
                    $owner = (int) $this->getUniqueValueFromDB("SELECT entity_owner FROM entity WHERE entity_id = $heroId");
                    $this->DbQuery("UPDATE player SET player_position_x = $x, player_position_y = $y WHERE player_id = $owner");
                    $placed['heroes'][$owner] = $heroId;
                }
                if ($cell === 'm') {
                    $this->DbQuery("INSERT INTO entity (entity_type, entity_type_arg, entity_tile_id, entity_health, entity_monster_size, entity_slot) VALUES ('monster', " . self::MONSTER . ", $tileId, $monsterHealth, 'small', 0)");
                    $placed['monsters'][] = (int) $this->getUniqueValueFromDB('SELECT MAX(entity_id) FROM entity');
                }
            }
        }
        if ($heroIds !== []) {
            throw new LogicException('The arena must place every hero.');
        }

        return $placed;
    }

    public function tileAt(int $x, int $y): int
    {
        $level = $this->level();

        return (int) $this->getUniqueValueFromDB("SELECT tile_id FROM tile WHERE tile_x = $x AND tile_y = $y AND tile_level = $level");
    }

    public function entity(int $entityId): ?array
    {
        return $this->getObjectFromDB("SELECT entity_id id, entity_type type, entity_tile_id tile_id, entity_health health, entity_state state FROM entity WHERE entity_id = $entityId");
    }

    public function player(int $playerId): array
    {
        return $this->getObjectFromDB("SELECT player_health health, player_score score, player_action_points action_points, player_free_move_available free_move_available, player_main_action_available main_action_available FROM player WHERE player_id = $playerId");
    }

    public function powerId(int $playerId, string $powerKey): int
    {
        return (int) $this->getUniqueValueFromDB("SELECT MIN(player_power_id) FROM player_power WHERE player_id = $playerId AND power_key = '$powerKey'");
    }

    public function powerCooldown(int $powerId): int
    {
        return (int) $this->getUniqueValueFromDB("SELECT power_cooldown FROM player_power WHERE player_power_id = $powerId");
    }

    public function givePowers(int $playerId, array $powerKeysBySlot): void
    {
        foreach ($powerKeysBySlot as $slot => $powerKey) {
            $this->DbQuery("UPDATE player_power SET power_key = '$powerKey' WHERE player_id = $playerId AND power_slot = $slot");
        }
    }

    public function notificationTypes(): array
    {
        return array_column($this->notifications, 'type');
    }

    public function notificationsOfType(string $type): array
    {
        return array_values(array_filter($this->notifications, static fn (array $n): bool => $n['type'] === $type));
    }

    public function clearNotifications(): void
    {
        $this->notifications = [];
    }

    public function setLevel(int $level): void
    {
        $this->DbQuery("UPDATE tile SET tile_level = $level WHERE tile_level = {$this->level()}");
        $this->tilesByLevel = [];
        $this->setGameStateValue('current_level', $level);
    }
}
