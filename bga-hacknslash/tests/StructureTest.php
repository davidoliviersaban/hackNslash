<?php

require_once __DIR__ . '/framework-stubs.php';
require_once dirname(__DIR__) . '/hacknslash.game.php';
require_once dirname(__DIR__) . '/hacknslash.action.php';

use PHPUnit\Framework\TestCase;

final class StructureTest extends TestCase
{
    private const GAME_END_STATE = 99;

    private static function path(string $relativePath): string
    {
        return dirname(__DIR__) . '/' . $relativePath;
    }

    private static function source(string $relativePath): string
    {
        return (string) file_get_contents(self::path($relativePath));
    }

    /** @return array<int, array<string, mixed>> */
    private static function states(): array
    {
        include self::path('states.inc.php');

        return $machinestates;
    }

    /** @return list<string> */
    private static function possibleActions(): array
    {
        $actions = [];
        foreach (self::states() as $state) {
            array_push($actions, ...($state['possibleactions'] ?? []));
        }

        return array_values(array_unique($actions));
    }

    /** @return list<string> */
    private static function serverSources(): array
    {
        return array_map(
            static fn (string $file): string => (string) file_get_contents($file),
            array_merge([self::path('hacknslash.game.php')], glob(self::path('modules/*.php')))
        );
    }

    /** @return list<string> */
    private static function serverMatches(string $pattern): array
    {
        $matches = [];
        foreach (self::serverSources() as $source) {
            preg_match_all($pattern, $source, $found);
            array_push($matches, ...$found[1]);
        }

        return array_values(array_unique($matches));
    }

    private static function gameMethodSource(string $method): string
    {
        $reflection = new ReflectionMethod(Hacknslash::class, $method);
        $lines = file((string) $reflection->getFileName());

        return implode('', array_slice($lines, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));
    }

    private static function jsMethodSource(string $method): string
    {
        $js = self::source('hacknslash.js');
        $open = strpos($js, '{', (int) strpos($js, $method . ': function'));
        $depth = 0;
        for ($i = $open; $i < strlen($js); $i++) {
            if ($js[$i] === '{') {
                $depth++;
            } elseif ($js[$i] === '}' && --$depth === 0) {
                return substr($js, $open, $i - $open + 1);
            }
        }

        return '';
    }

    /** @return list<string> */
    private static function declaredPlayerStats(): array
    {
        $stats = json_decode((string) preg_replace('#^\s*//.*$#m', '', self::source('stats.jsonc')), true, 512, JSON_THROW_ON_ERROR);

        return array_keys($stats['player']);
    }

    public function testRequiredBgaFilesExist(): void
    {
        $required = [
            'gameinfos.inc.php',
            'dbmodel.sql',
            'material.inc.php',
            'stats.jsonc',
            'states.inc.php',
            'hacknslash.game.php',
            'hacknslash.action.php',
            'hacknslash.js',
            'hacknslash.css',
        ];

        foreach ($required as $file) {
            $this->assertFileExists(self::path($file));
        }
    }

    public function testEveryTransitionTargetsADeclaredState(): void
    {
        $states = self::states();

        foreach ($states as $state) {
            foreach ($state['transitions'] ?? [] as $transition => $target) {
                $this->assertTrue(
                    $target === self::GAME_END_STATE || isset($states[$target]),
                    "{$state['name']} transition '$transition' targets undeclared state $target"
                );
            }
        }
    }

    public function testEveryStateIsReachableFromTheSetupState(): void
    {
        $states = self::states();
        $reached = [min(array_keys($states))];
        for ($i = 0; $i < count($reached); $i++) {
            foreach ($states[$reached[$i]]['transitions'] ?? [] as $target) {
                if (isset($states[$target]) && !in_array($target, $reached, true)) {
                    $reached[] = $target;
                }
            }
        }

        foreach ($states as $id => $state) {
            $this->assertContains($id, $reached, "{$state['name']} is unreachable");
        }
    }

    public function testEveryStateHookIsAPublicGameMethod(): void
    {
        foreach (self::states() as $state) {
            foreach (['action', 'args'] as $hook) {
                if (!isset($state[$hook])) {
                    continue;
                }
                $method = $state[$hook];
                $this->assertTrue(method_exists(Hacknslash::class, $method), "{$state['name']} $hook $method is not defined");
                $this->assertTrue((new ReflectionMethod(Hacknslash::class, $method))->isPublic(), "{$state['name']} $hook $method is not public");
            }
        }
    }

    public function testEveryPossibleActionHasAnAjaxEntryPointAndAGameMethod(): void
    {
        $entryPoints = array_values(array_filter(
            array_map(static fn (ReflectionMethod $method): string => $method->name, (new ReflectionClass(action_hacknslash::class))->getMethods(ReflectionMethod::IS_PUBLIC)),
            static fn (string $name): bool => str_starts_with($name, 'act')
        ));

        $this->assertEqualsCanonicalizing(self::possibleActions(), $entryPoints);
        foreach (self::possibleActions() as $action) {
            $this->assertTrue(method_exists(Hacknslash::class, $action), "$action has no game method");
            $this->assertTrue((new ReflectionMethod(Hacknslash::class, $action))->isPublic(), "$action is not public");
        }
    }

    public function testClientOnlySendsDeclaredActions(): void
    {
        preg_match_all("/'(act[A-Z]\w*)'/", self::source('hacknslash.js'), $matches);

        $this->assertNotEmpty($matches[1]);
        foreach (array_unique($matches[1]) as $action) {
            $this->assertContains($action, self::possibleActions(), "Client sends $action, which no state accepts");
        }
    }

    public function testStateHooksDoNotReadTheCurrentPlayer(): void
    {
        foreach (self::states() as $state) {
            foreach (['action', 'args'] as $hook) {
                if (isset($state[$hook])) {
                    $this->assertStringNotContainsString('getCurrentPlayerId(', self::gameMethodSource($state[$hook]), "{$state['name']} $hook");
                }
            }
        }
    }

    public function testZombieTurnHandlesEveryPlayerState(): void
    {
        $zombieTurn = self::gameMethodSource('zombieTurn');

        foreach (self::states() as $state) {
            if (in_array($state['type'], ['activeplayer', 'multipleactiveplayer'], true)) {
                $this->assertStringContainsString("'" . $state['name'] . "'", $zombieTurn, $state['name']);
            }
        }
    }

    public function testGameDoesNotOverrideTheFrameworkFinalGameEndArgs(): void
    {
        $this->assertFalse(method_exists(Hacknslash::class, 'argGameEnd'));
    }

    public function testEveryClientSubscriptionHasAServerEmitter(): void
    {
        $emitted = array_merge(
            self::serverMatches("/notifyAllPlayers\(\s*'(\w+)'/"),
            self::serverMatches("/notifyPlayer\(\s*[^,]+,\s*'(\w+)'/"),
            self::serverMatches("/'type'\s*=>\s*'(\w+)'/"),
            array_values((new ReflectionClass(HNS_FreeActionEngine::class))->getConstants())
        );
        preg_match_all("/'(\w+)'/", self::jsMethodSource('setupNotifications'), $matches);
        $subscribed = array_filter($matches[1], static fn (string $name): bool => !str_starts_with($name, 'notif_'));

        $this->assertNotEmpty($subscribed);
        foreach ($subscribed as $notification) {
            $this->assertContains($notification, $emitted, "Client subscribes to $notification, which the server never sends");
        }
    }

    public function testEveryDirectServerNotificationIsSubscribedByTheClient(): void
    {
        $direct = array_merge(
            self::serverMatches("/notifyAllPlayers\(\s*'(\w+)'/"),
            self::serverMatches("/notifyPlayer\(\s*[^,]+,\s*'(\w+)'/")
        );
        $setupNotifications = self::jsMethodSource('setupNotifications');

        $this->assertNotEmpty($direct);
        foreach ($direct as $notification) {
            $this->assertStringContainsString("'$notification'", $setupNotifications, "Server sends $notification, which the client ignores");
        }
    }

    public function testEveryStatWrittenByNameIsDeclared(): void
    {
        $written = self::serverMatches("/Stat\((?:[^;]*?),\s*'([a-z][a-z0-9_]*)'\s*,\s*(?:\(int\)\s*)?\\$/");

        $this->assertNotEmpty($written);
        foreach ($written as $stat) {
            $this->assertContains($stat, self::declaredPlayerStats(), "$stat is written but not declared in stats.jsonc");
        }
    }

    public function testEveryPowerHasDeclaredPlayedAndTakenStats(): void
    {
        include self::path('modules/material/bonus_cards.inc.php');
        $declared = self::declaredPlayerStats();

        foreach ($bonus_cards as $powerKey => $power) {
            $this->assertContains('power_played_' . $powerKey, $declared);
            if ((int) $power['rank'] > 0) {
                $this->assertContains('power_taken_' . $powerKey, $declared);
            }
        }
    }

    public function testBgaImageFolderShipsOnlyWebpGameAssets(): void
    {
        exec('git -C ' . escapeshellarg(self::path('img')) . ' ls-files --cached --others --exclude-standard', $files, $exitCode);
        $this->assertSame(0, $exitCode, 'git lists the files a deploy ships; gitignored local files such as .DS_Store never reach BGA');
        $this->assertNotEmpty($files);

        $metadata = ['game_box.png' => 280, 'game_icon.png' => 50, 'publisher.png' => 280];
        foreach ($files as $relative) {
            if ($relative === 'README.md') {
                continue;
            }
            if (isset($metadata[$relative])) {
                [$width, $height, $type] = getimagesize(self::path('img/' . $relative));
                $this->assertSame([$metadata[$relative], $metadata[$relative], IMAGETYPE_PNG], [$width, $height, $type], $relative);
                continue;
            }
            $this->assertStringEndsWith('.webp', $relative);
            $this->assertDoesNotMatchRegularExpression('#^(illustrations|cards/boards|cards/placeholders|tiles/actions|tiles/free)/#', $relative);
        }
    }

    public function testShippedPhpReadsRequestInputOnlyThroughGetArg(): void
    {
        $shipped = array_merge(glob(self::path('*.php')), glob(self::path('modules/*.php')), glob(self::path('modules/material/*.php')));

        foreach ($shipped as $file) {
            $this->assertDoesNotMatchRegularExpression('/\$_(REQUEST|GET|POST|COOKIE)\b/', (string) file_get_contents($file), basename($file) . ' reads request input directly, which the BGA Studio security scan refuses');
        }
    }
}
