# Code Review Fixes

Structural and code-quality fixes found in the review of 2026-12-31. Each item names the evidence, the fix, and the check that proves it. Line numbers refer to commit `e91bf93`.

## Status

Items 1 to 7 are done and merged. Power, monster and boss tests use test-local fixture material, so balance edits to `modules/material/` no longer break them. The suite runs on PHPUnit 13.

Item 8 is not done, on purpose. `free_chain.passed_player_ids` is `TEXT NOT NULL` without a default, so removing the write while existing tables keep the column would break every insert. The state shape annotations only pay off with PHPStan, which the project does not use.

`tests/GameFlowTest.php` covers the behaviors that live in `hacknslash.game.php`: setup, free move, attacks, turn and round flow, traps, defeat, victory, shared rewards, upgrades and zombie handling. It runs the real game class against a fake BGA `Table` in `tests/framework-stubs.php`, backed by an in-memory SQLite database built from `dbmodel.sql` and a state machine read from `states.inc.php`. The fake throws where BGA silently loses data, for example when `getCollectionFromDb` would overwrite rows sharing a key.

Not verified on BGA Studio: zombie handling, old Studio tables created before May 2026, which lack the columns the removed runtime migrations used to add, and the property declarations added to `Hacknslash`. Client rendering in `hacknslash.js` has no test.

`AssetExistenceTest` stays red until `tiles/markers/free-action.webp` exists.

## 1. A player who quits blocks the table

`zombieTurn` (`hacknslash.game.php:1590`) handles only `activeplayer` states and throws for every other type. Both states where players act, `playerTurn` and `upgradeReward`, are `multipleactiveplayer` (`states.inc.php:22` and `:85`). When a player goes zombie in either state, the table throws instead of moving on. This comes from reading the code. It has not been reproduced on BGA Studio.

**Fix.** Handle `multipleactiveplayer`. In `playerTurn`, end the zombie's turn and call `setPlayerNonMultiactive`. In `upgradeReward`, skip the reward and do the same.

**Done when.** A BGA Studio table where one player goes zombie in each of the two states keeps playing.

## 2. Schema migrations contradict each other

`hacknslash.game.php:894-910` holds three empty `ensure*Table()` functions with six call sites. Their comment says to avoid runtime DDL because it can deadlock page loads. `HNS_Board.php:114-198` still runs `SHOW COLUMNS` and, if needed, `ALTER TABLE` on every state read. The three columns it adds are already declared in `dbmodel.sql` (lines 28, 46, 60).

**Fix.** Delete the empty functions, their calls, the three `ensure*Column()` functions and their calls. Nothing to add.

**Done when.** No `ALTER TABLE` or `SHOW COLUMNS` is left outside `dbmodel.sql`, and the suite still passes.

## 3. StructureTest checks source text, not behavior

`tests/StructureTest.php` has 55 tests and 534 assertions that search the source files for strings. Line 58, for example, requires the exact text `$this->getPlayerNameById($playerId)` in `hacknslash.game.php`. A rename that keeps the behavior breaks it, and a bug written with the right strings passes.

**Fix.** Keep only the BGA convention checks no other test covers, such as the file names and the declared states and stats. Replace the rest with behavior tests on the engines, or delete them when an engine test already covers the behavior.

**Done when.** Renaming a private helper in `hacknslash.game.php` does not break any test.

## 4. Pathfinding is duplicated between two engines

`reachableTilesBySteps`, `neighboursForMoveMetric`, `closestHeroId` and `bestReachableTileToward` exist in both `HNS_MonsterAi` and `HNS_BossEngine`. The two BFS versions differ only in parameter shape and variable names. They have already diverged, because the `maxSteps <= 0` guard exists only in `HNS_MonsterAi`. `nextEntityId` is duplicated too, although the `HNS_GameEngine:379` version is already public.

**Fix.** Move the movement functions into a single module that both engines call, and delete the copies. `HNS_BossEngine` calls `HNS_GameEngine::nextEntityId`.

**Done when.** Each function exists once, and `MonsterAiTest` and `BossEngineTest` pass unchanged.

## 5. Effects are dispatched by strings in several files

`HNS_PowerResolver::resolve` chains nine `if` on `$power['effect']` (`HNS_PowerResolver.php:20-56`). The client repeats 25 `.effect === '...'` comparisons in `hacknslash.js`. Adding an effect means editing at least two `if` chains and the material.

**Fix.** On the server, replace the `if` chain with a table from effect to resolver function. The material invariant test then reads that table instead of a hardcoded list, so an effect without a handler fails the suite.

**Done when.** Adding an effect to the server means one table entry plus its function.

## 6. hacknslash.game.php is too large

The file is 1601 lines. The statistics code, roughly lines 653 to 1007, holds 25 functions on its own. `AGENTS.md` already asks for reusable logic in `modules/HNS_*.php` traits. The longest method is `actPlayCard` at 77 lines.

**Fix.** Extract an `HNS_Stats` trait. Split `actPlayCard` into steps whose names say what they do.

**Done when.** `hacknslash.game.php` no longer contains statistics code, and the suite passes unchanged.

## 7. Monsters have two sources

`modules/material/monsters.inc.php:3` says "Placeholder material. Replace or generate from src/resources/bestiary.csv later". It never happened, so the CSV and the PHP are both maintained by hand and drift apart.

**Fix.** Choose one source. Either generate `monsters.inc.php` from `bestiary.csv` with a script, or declare the PHP the source and stop maintaining the CSV columns it covers.

**Done when.** A monster stat is edited in one place only.

## 8. Minor

- The column `free_chain.passed_player_ids` is always written as `'[]'` and never read (`hacknslash.game.php:570`, `dbmodel.sql:69`). Drop it.
- The engine state array has no declared shape. PHPStan `array{...}` annotations on `loadEngineState` (`HNS_Board.php:46`) are enough, without introducing classes.
