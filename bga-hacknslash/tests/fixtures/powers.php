<?php

$melee = static fn (int $rank, int $damage, string $metric, ?string $upgradesTo): array => [
    'name' => 'Test power',
    'rank' => $rank,
    'effect' => 'attack',
    'targets' => 1,
    'damage' => $damage,
    'range' => [0, 1],
    'range_metric' => $metric,
    'cooldown' => 2,
    'free_triggers' => [],
    'upgrades_to' => $upgradesTo,
];

return [
    'attack' => $melee(0, 1, 'chebyshev', null),
    'strike' => $melee(0, 2, 'orthogonal', null),
    'alpha_1' => $melee(1, 1, 'orthogonal', 'alpha_2'),
    'alpha_2' => $melee(2, 2, 'orthogonal', null),
    'beta_1' => $melee(1, 1, 'chebyshev', 'beta_2'),
    'beta_2' => $melee(2, 2, 'chebyshev', null),
    'gamma_1' => $melee(1, 1, 'orthogonal', null),
    'delta_1' => $melee(1, 1, 'orthogonal', null),
];
