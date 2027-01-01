<?php

final class HNS_Pathfinding
{
    /** @param array<string, mixed> $state */
    public static function closestHeroId(int $entityId, array $state): ?int
    {
        $entityTile = HNS_BoardRules::entityTile($state, $entityId);
        $closestHeroId = null;
        $closestDistance = PHP_INT_MAX;

        foreach ($state['entities'] as $heroId => $entity) {
            if (($entity['type'] ?? null) !== 'hero' || ($entity['state'] ?? 'active') !== 'active') {
                continue;
            }

            $distance = HNS_BoardRules::distance($entityTile, HNS_BoardRules::entityTile($state, (int) $heroId));
            if ($distance < $closestDistance || ($distance === $closestDistance && (int) $heroId < (int) ($closestHeroId ?? PHP_INT_MAX))) {
                $closestDistance = $distance;
                $closestHeroId = (int) $heroId;
            }
        }

        return $closestHeroId;
    }

    /**
     * @param array<string, mixed> $from
     * @param array<int, array<string, mixed>> $tiles
     * @param array<int, array<string, mixed>> $entities
     * @return array<int, int>
     */
    public static function reachableTilesBySteps(array $from, array $tiles, array $entities, int $movingEntityId, string $moveMetric, int $maxSteps): array
    {
        if ($maxSteps <= 0) {
            return [];
        }

        $queue = [(int) $from['id']];
        $stepsByTileId = [(int) $from['id'] => 0];

        for ($index = 0; $index < count($queue); $index++) {
            $currentTileId = $queue[$index];
            $currentTile = $tiles[$currentTileId];
            $currentSteps = $stepsByTileId[$currentTileId];
            if ($currentSteps >= $maxSteps) {
                continue;
            }

            foreach (self::neighboursForMoveMetric($currentTile, $tiles, $moveMetric) as $tile) {
                $tileId = (int) $tile['id'];
                if (isset($stepsByTileId[$tileId]) || !HNS_BoardRules::canTraverseTerrain($tile, $entities[$movingEntityId])) {
                    continue;
                }
                if (!HNS_BoardRules::canEnterTile($tileId, $entities, $entities[$movingEntityId], $movingEntityId)) {
                    continue;
                }

                $stepsByTileId[$tileId] = $currentSteps + 1;
                $queue[] = $tileId;
            }
        }

        unset($stepsByTileId[(int) $from['id']]);

        return $stepsByTileId;
    }

    /**
     * @param array<string, mixed> $tile
     * @param array<int, array<string, mixed>> $tiles
     * @return array<int, array<string, mixed>>
     */
    public static function neighboursForMoveMetric(array $tile, array $tiles, string $moveMetric): array
    {
        $neighbours = [];
        foreach ($tiles as $candidate) {
            $distance = $moveMetric === 'chebyshev'
                ? HNS_BoardRules::diagonalDistance($tile, $candidate)
                : HNS_BoardRules::distance($tile, $candidate);
            if ($distance === 1) {
                $neighbours[] = $candidate;
            }
        }

        return $neighbours;
    }
}
