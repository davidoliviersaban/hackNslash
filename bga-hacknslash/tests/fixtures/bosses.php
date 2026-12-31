<?php

// Test fixture bosses: frozen copies for testing mechanics.
// Balance changes to modules/material/bosses.inc.php must not break these tests.

$bosses = [
    'slasher' => [
        'name' => 'Test Slasher',
        'default_order' => 1,
        'phases' => [
            1 => [
                'health' => 8,
                'move' => 2,
                'move_metric' => 'orthogonal',
                'range' => 1,
                'range_metric' => 'chebyshev',
                'damage' => 2,
                'size' => 'boss',
                'can_attack' => true,
                'can_move' => true,
                'can_attack_and_move' => true,
            ],
            2 => [
                'health' => 8,
                'move' => 2,
                'move_metric' => 'orthogonal',
                'range' => 1,
                'range_metric' => 'chebyshev',
                'damage' => 2,
                'size' => 'boss',
                'can_attack' => true,
                'can_move' => true,
                'can_attack_and_move' => true,
                'pre_actions' => [
                    ['type' => 'spawn_minions', 'count' => 2, 'monster_ids' => [1, 2]],
                ],
            ],
            3 => [
                'health' => 8,
                'move' => 2,
                'move_metric' => 'orthogonal',
                'range' => 1,
                'range_metric' => 'chebyshev',
                'damage' => 2,
                'size' => 'boss',
                'can_attack' => true,
                'can_move' => true,
                'can_attack_and_move' => true,
                'pre_actions' => [
                    ['type' => 'grant_shield'],
                    ['type' => 'spawn_minions', 'count' => 2, 'monster_ids' => [1, 2]],
                ],
            ],
        ],
    ],
    'striker' => [
        'name' => 'Test Striker',
        'default_order' => 2,
        'phases' => [
            1 => [
                'health' => 10,
                'effect' => 'move_area_attack',
                'move' => 1,
                'move_metric' => 'chebyshev',
                'distance' => [0, 1],
                'range_metric' => 'chebyshev',
                'area' => [0, 1],
                'area_metric' => 'chebyshev',
                'damage' => 2,
                'size' => 'boss',
                'can_attack' => true,
                'can_move' => true,
                'can_attack_and_move' => true,
            ],
            2 => [
                'health' => 10,
                'effect' => 'move_area_attack',
                'move' => 1,
                'move_metric' => 'chebyshev',
                'distance' => [0, 1],
                'range_metric' => 'chebyshev',
                'area' => [0, 1],
                'area_metric' => 'chebyshev',
                'damage' => 2,
                'size' => 'boss',
                'can_attack' => true,
                'can_move' => true,
                'can_attack_and_move' => true,
                'pre_actions' => [
                    ['type' => 'charge', 'damage' => 1, 'range' => 1, 'range_metric' => 'orthogonal'],
                ],
            ],
            3 => [
                'health' => 10,
                'effect' => 'move_area_attack',
                'move' => 1,
                'move_metric' => 'chebyshev',
                'distance' => [0, 1],
                'range_metric' => 'chebyshev',
                'area' => [0, 1],
                'area_metric' => 'chebyshev',
                'damage' => 2,
                'size' => 'boss',
                'can_attack' => true,
                'can_move' => true,
                'can_attack_and_move' => true,
                'pre_actions' => [
                    ['type' => 'grant_shield'],
                    ['type' => 'charge', 'damage' => 1, 'range' => 1, 'range_metric' => 'orthogonal'],
                ],
            ],
        ],
    ],
];

return $bosses;
