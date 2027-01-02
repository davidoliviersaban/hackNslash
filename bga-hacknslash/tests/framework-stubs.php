<?php

namespace Bga\GameFramework {
    class Table
    {
        public $gamestate;
        public $bga;
        public array $notifications = [];
        public array $stats = [];
        public int $currentPlayerId = 0;
        public \PDO $db;
        private array $gameStateLabels = [];
        private array $gameStateValues = [];
        private array $declaredStats;

        public function __construct()
        {
            $root = dirname(__DIR__);
            $this->db = \FakeBgaDatabase::create((string) file_get_contents($root . '/dbmodel.sql'));
            $this->gamestate = new \FakeBgaGameState($this, $root . '/states.inc.php');
            $this->bga = new \FakeBgaServices($this);
            $stats = json_decode((string) preg_replace('#^\s*//.*$#m', '', (string) file_get_contents($root . '/stats.jsonc')), true, 512, JSON_THROW_ON_ERROR);
            $this->declaredStats = ['player' => array_keys($stats['player'] ?? []), 'table' => array_keys($stats['table'] ?? [])];
        }

        public function DbQuery(string $sql): void
        {
            $this->db->exec(\FakeBgaDatabase::toSqlite($sql));
        }

        public function getCollectionFromDb(string $sql, bool $singleValue = false): array
        {
            $result = [];
            foreach ($this->rows($sql) as $row) {
                $key = reset($row);
                if (array_key_exists($key, $result)) {
                    throw new \feException("getCollectionFromDb would overwrite rows sharing the key $key: $sql");
                }
                $result[$key] = $singleValue ? next($row) : $row;
            }

            return $result;
        }

        public function getObjectFromDB(string $sql): ?array
        {
            $rows = $this->rows($sql);
            if (count($rows) > 1) {
                throw new \feException("Too many rows: $sql");
            }

            return $rows[0] ?? null;
        }

        public function getObjectListFromDB(string $sql): array
        {
            return $this->rows($sql);
        }

        public function getUniqueValueFromDB(string $sql): mixed
        {
            $row = $this->getObjectFromDB($sql);

            return $row === null ? null : reset($row);
        }

        public function escapeStringForDB(string $value): string
        {
            return str_replace("'", "''", $value);
        }

        public function initGameStateLabels(array $labels): void
        {
            $this->gameStateLabels = $labels;
        }

        public function setGameStateInitialValue(string $label, int $value): void
        {
            $this->setGameStateValue($label, $value);
        }

        public function setGameStateValue(string $label, int $value): void
        {
            if (!isset($this->gameStateLabels[$label])) {
                throw new \feException("Unknown game state label $label");
            }
            $this->gameStateValues[$label] = $value;
        }

        public function getGameStateValue(string $label): string
        {
            if (!array_key_exists($label, $this->gameStateValues)) {
                throw new \feException("Game state value $label was never set");
            }

            return (string) $this->gameStateValues[$label];
        }

        public function getGameinfos(): array
        {
            $gameinfos = [];
            include dirname(__DIR__) . '/gameinfos.inc.php';

            return $gameinfos;
        }

        public function reloadPlayersBasicInfos(): void
        {
        }

        public function loadPlayersBasicInfos(): array
        {
            return $this->getCollectionFromDb('SELECT player_id, player_name, player_color, player_no FROM player ORDER BY player_id');
        }

        public function getPlayerNameById(int $playerId): string
        {
            return (string) $this->getUniqueValueFromDB("SELECT player_name FROM player WHERE player_id = $playerId");
        }

        public function getCurrentPlayerId(): int
        {
            if ($this->currentPlayerId <= 0) {
                throw new \feException('No current player');
            }

            return $this->currentPlayerId;
        }

        public function getActivePlayerId(): int
        {
            return $this->gamestate->activePlayerId;
        }

        public function checkAction(string $action, bool $throw = true): bool
        {
            $allowed = in_array($action, $this->gamestate->state()['possibleactions'] ?? [], true)
                && $this->gamestate->isPlayerActive($this->getCurrentPlayerId());
            if (!$allowed && $throw) {
                throw new \feException("Action $action is not allowed now");
            }

            return $allowed;
        }

        public function notifyAllPlayers(string $type, string $log, array $args): void
        {
            $this->notifications[] = ['type' => $type, 'log' => $log, 'args' => $args];
        }

        public function initStat(string $table, string $name, int $value, ?int $playerId = null): void
        {
            $this->assertStatDeclared($playerId === null ? 'table' : 'player', $name);
            $this->stats[$playerId ?? 'table'][$name] = $value;
        }

        public function incStat(int $delta, string $name, ?int $playerId = null): void
        {
            $this->assertStatDeclared($playerId === null ? 'table' : 'player', $name);
            $this->stats[$playerId ?? 'table'][$name] = ($this->stats[$playerId ?? 'table'][$name] ?? 0) + $delta;
        }

        public function setStat(int $value, string $name, ?int $playerId = null): void
        {
            $this->assertStatDeclared($playerId === null ? 'table' : 'player', $name);
            $this->stats[$playerId ?? 'table'][$name] = $value;
        }

        private function assertStatDeclared(string $table, string $name): void
        {
            if (!in_array($name, $this->declaredStats[$table], true)) {
                throw new \feException("Unknown statistic id $name");
            }
        }

        private function rows(string $sql): array
        {
            return $this->db->query(\FakeBgaDatabase::toSqlite($sql))->fetchAll(\PDO::FETCH_ASSOC);
        }
    }
}

namespace {
    class APP_GameAction
    {
    }

    class feException extends Exception
    {
    }

    class BgaUserException extends feException
    {
    }

    class BgaVisibleSystemException extends feException
    {
    }

    final class FakeBgaDatabase
    {
        private const PLAYER_TABLE = 'CREATE TABLE player (
            player_id INTEGER PRIMARY KEY,
            player_no INTEGER NOT NULL DEFAULT 0,
            player_name VARCHAR(32) NOT NULL,
            player_avatar VARCHAR(10) NOT NULL DEFAULT \'\',
            player_color VARCHAR(6) NOT NULL,
            player_canal VARCHAR(32) NOT NULL DEFAULT \'\',
            player_score INT NOT NULL DEFAULT 0,
            player_score_aux INT NOT NULL DEFAULT 0,
            player_zombie TINYINT NOT NULL DEFAULT 0,
            player_eliminated TINYINT NOT NULL DEFAULT 0,
            player_is_multiactive TINYINT NOT NULL DEFAULT 0
        )';

        public static function create(string $dbmodel): PDO
        {
            $pdo = new PDO('sqlite::memory:');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
            $pdo->exec(self::PLAYER_TABLE);
            foreach (self::statements($dbmodel) as $statement) {
                $pdo->exec(self::schemaToSqlite($statement));
            }

            return $pdo;
        }

        public static function toSqlite(string $sql): string
        {
            return (string) preg_replace(
                '/^\s*DELETE\s+(\w+)\s+FROM\s+(\w+)\s+\1\s+(JOIN\s.*)$/is',
                'DELETE FROM $2 WHERE rowid IN (SELECT $1.rowid FROM $2 $1 $3)',
                $sql
            );
        }

        private static function statements(string $dbmodel): array
        {
            $withoutComments = (string) preg_replace('/^\s*--.*$/m', '', $dbmodel);

            return array_values(array_filter(array_map('trim', explode(';', $withoutComments))));
        }

        private static function schemaToSqlite(string $statement): string
        {
            $sql = (string) preg_replace("/\s+COMMENT\s+'[^']*'/i", '', $statement);
            $sql = (string) preg_replace('/\)\s*ENGINE=.*$/is', ')', $sql);
            $sql = (string) preg_replace('/`(\w+)`\s+INT\(\d+\)\s+UNSIGNED\s+NOT\s+NULL\s+AUTO_INCREMENT/i', '`$1` INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
            $sql = (string) preg_replace('/\s+UNSIGNED\b/i', '', $sql);
            if (stripos($sql, 'AUTOINCREMENT') !== false) {
                $sql = (string) preg_replace('/,\s*PRIMARY KEY\s*\([^)]*\)/i', '', $sql);
            }
            $sql = (string) preg_replace('/,\s*UNIQUE KEY\s+`\w+`\s*\(([^)]*)\)/i', ', UNIQUE ($1)', $sql);
            $sql = (string) preg_replace('/,\s*KEY\s+`\w+`\s*\((?:[^()]|\(\d+\))*\)/i', '', $sql);

            return $sql;
        }
    }

    final class FakeBgaGameState
    {
        public int $stateId = 2;
        public int $activePlayerId = 0;
        public array $history = [];
        private array $states;
        private array $multiactive = [];
        private int $transitions = 0;

        public function __construct(private object $game, string $statesFile)
        {
            $machinestates = [];
            include $statesFile;
            $machinestates[99] ??= ['name' => 'gameEnd', 'type' => 'manager', 'transitions' => []];
            $this->states = $machinestates;
        }

        public function state(): array
        {
            return $this->states[$this->stateId];
        }

        public function stateName(): string
        {
            return (string) $this->state()['name'];
        }

        public function jumpTo(int $stateId): void
        {
            $this->enter($stateId);
        }

        public function nextState(string $transition = ''): void
        {
            $transitions = $this->state()['transitions'] ?? [];
            if (!array_key_exists($transition, $transitions)) {
                if ($transition === '' && count($transitions) === 1) {
                    $transition = (string) array_key_first($transitions);
                } else {
                    throw new feException("State {$this->stateName()} has no transition '$transition'");
                }
            }
            $this->enter((int) $transitions[$transition]);
        }

        public function changeActivePlayer(int $playerId): void
        {
            $this->activePlayerId = $playerId;
        }

        public function setAllPlayersMultiactive(): void
        {
            $this->multiactive = array_map('intval', array_keys($this->game->getCollectionFromDb('SELECT player_id FROM player WHERE player_zombie = 0')));
        }

        public function setPlayersMultiactive(array $players, string $nextIfNone, bool $exclusive = false): bool
        {
            $players = array_map('intval', $players);
            $this->multiactive = $exclusive ? $players : array_values(array_unique([...$this->multiactive, ...$players]));
            if ($this->multiactive === []) {
                $this->nextState($nextIfNone);

                return true;
            }

            return false;
        }

        public function setPlayerNonMultiactive(int $playerId, string $nextState): bool
        {
            $this->multiactive = array_values(array_diff($this->multiactive, [$playerId]));
            if ($this->multiactive === []) {
                $this->nextState($nextState);

                return true;
            }

            return false;
        }

        public function getActivePlayerList(): array
        {
            return $this->multiactive;
        }

        public function isPlayerActive(int $playerId): bool
        {
            return ($this->state()['type'] ?? '') === 'multipleactiveplayer'
                ? in_array($playerId, $this->multiactive, true)
                : $playerId === $this->activePlayerId;
        }

        private function enter(int $stateId): void
        {
            if (!isset($this->states[$stateId])) {
                throw new feException("Unknown state $stateId");
            }
            if (++$this->transitions > 500) {
                throw new feException('State machine loops');
            }
            $this->stateId = $stateId;
            $this->history[] = $this->stateName();
            $action = $this->states[$stateId]['action'] ?? null;
            if ($action !== null && $stateId !== 2) {
                $this->game->$action();
            }
        }
    }

    final class FakeBgaServices
    {
        public FakeBgaScore $playerScore;
        public FakeBgaDeckFactory $deckFactory;

        public function __construct(object $game)
        {
            $this->playerScore = new FakeBgaScore($game);
            $this->deckFactory = new FakeBgaDeckFactory($game);
        }
    }

    final class FakeBgaScore
    {
        public function __construct(private object $game)
        {
        }

        public function set(int $playerId, int $score): void
        {
            $this->game->DbQuery("UPDATE player SET player_score = $score WHERE player_id = $playerId");
        }

        public function get(int $playerId): int
        {
            return (int) $this->game->getUniqueValueFromDB("SELECT player_score FROM player WHERE player_id = $playerId");
        }
    }

    final class FakeBgaDeckFactory
    {
        public function __construct(private object $game)
        {
        }

        public function createDeck(string $table): FakeBgaDeck
        {
            return new FakeBgaDeck($this->game, $table);
        }
    }

    final class FakeBgaDeck
    {
        public function __construct(private object $game, private string $table)
        {
        }

        public function createCards(array $cards, string $location = 'deck', ?int $locationArg = null): void
        {
            foreach ($cards as $card) {
                for ($i = 0; $i < (int) ($card['nbr'] ?? 1); $i++) {
                    $type = $this->game->escapeStringForDB((string) $card['type']);
                    $typeArg = (int) $card['type_arg'];
                    $safeLocation = $this->game->escapeStringForDB($location);
                    $arg = (int) ($locationArg ?? 0);
                    $this->game->DbQuery("INSERT INTO {$this->table} (card_type, card_type_arg, card_location, card_location_arg) VALUES ('$type', $typeArg, '$safeLocation', $arg)");
                }
            }
        }

        public function getCardsInLocation(string $location, ?int $locationArg = null): array
        {
            $safeLocation = $this->game->escapeStringForDB($location);
            $argFilter = $locationArg === null ? '' : " AND card_location_arg = $locationArg";
            $cards = [];
            foreach ($this->game->getCollectionFromDb("SELECT card_id id, card_type type, card_type_arg type_arg, card_location location, card_location_arg location_arg FROM {$this->table} WHERE card_location = '$safeLocation'$argFilter ORDER BY card_location_arg, card_id") as $id => $card) {
                $cards[(int) $id] = $card;
            }

            return $cards;
        }

        public function moveCard(int $cardId, string $location, int $locationArg = 0): void
        {
            $safeLocation = $this->game->escapeStringForDB($location);
            $this->game->DbQuery("UPDATE {$this->table} SET card_location = '$safeLocation', card_location_arg = $locationArg WHERE card_id = $cardId");
        }

        public function shuffle(string $location): void
        {
            $ids = array_keys($this->getCardsInLocation($location));
            foreach (array_values($ids) as $position => $id) {
                $this->game->DbQuery("UPDATE {$this->table} SET card_location_arg = $position WHERE card_id = $id");
            }
        }
    }
}
