<?php

use PHPUnit\Framework\TestCase;

final class TranslationScanTest extends TestCase
{
    public function testServerTranslationMarkersUseLiteralStrings(): void
    {
        $root = dirname(__DIR__);
        $invalid = [];
        foreach (glob($root . '/{,modules/,modules/material/}*.php', GLOB_BRACE) as $path) {
            $tokens = PhpToken::tokenize(file_get_contents($path), TOKEN_PARSE);
            $tokens = array_values(array_filter($tokens, static fn(PhpToken $t) => !$t->isIgnorable()));
            foreach ($tokens as $i => $token) {
                if ($token->id !== T_STRING || !in_array($token->text, ['clienttranslate', 'totranslate'], true)) {
                    continue;
                }
                if ($tokens[$i + 1]->text !== '(' || $tokens[$i + 2]->id !== T_CONSTANT_ENCAPSED_STRING
                    || $tokens[$i + 3]->text !== ')') {
                    $invalid[] = basename($path) . ':' . $token->line;
                }
            }
        }
        self::assertSame([], $invalid);
    }
}
