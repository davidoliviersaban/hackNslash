<?php

$small = static fn (string $key): array => [$key => ['name' => $key, 'map' => [
    '# # # X # # #',
    '# a A . B b #',
    '# o . . . o #',
    '# . . . . . #',
    '# c . C . d #',
    '# . H o H . #',
    '# # # E # # #',
]]];
$large = static fn (string $key): array => [$key => ['name' => $key, 'map' => [
    '# # # # X # # # #',
    '# a . A . B . b #',
    '# o . . . . . o #',
    '# . . . . . . . #',
    '# . . . . . . . #',
    '# c . . C . . d #',
    '# . . . . . . . #',
    '# . . H . H . . #',
    '# # # # E # # # #',
]]];
$boss = static fn (string $key): array => [$key => ['name' => $key, 'map' => [
    '# # # # X # # # #',
    '# . . . . . . . #',
    '# o . . K . . o #',
    '# . . . . . . . #',
    '# . . . . . . . #',
    '# . . . . . . . #',
    '# . . . . . . . #',
    '# . . H . H . . #',
    '# # # # E # # # #',
]]];

return [
    'dungeon_5' => [$small('s1a') + $small('s1b'), $small('s2a') + $small('s2b'), $small('s3a') + $small('s3b')],
    'dungeon_7' => [$large('l1a') + $large('l1b'), $large('l2a') + $large('l2b'), $large('l3a') + $large('l3b'), $large('l4a') + $large('l4b')],
    'boss' => [$boss('b1a') + $boss('b1b')],
];
