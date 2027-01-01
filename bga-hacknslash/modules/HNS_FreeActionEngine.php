<?php

final class HNS_FreeActionEngine
{
    public const EVENT_AFTER_MOVE = 'afterMove';
    public const EVENT_AFTER_MOVEMENT_POWER = 'afterMovementPower';
    public const EVENT_AFTER_PUSH_OR_PULL = 'afterPushOrPull';
    public const EVENT_AFTER_KILL = 'afterKill';
    public const EVENT_AFTER_CARD_PLAYED = 'afterCardPlayed';
    public const EVENT_AFTER_DASH_ATTACK = 'afterDashAttack';
    public const EVENT_REINFORCE_NEXT_CARD = 'reinforceNextCard';
    public const EVENT_ENTITY_DAMAGED = 'entityDamaged';

    /** @var array<int, array<string, mixed>> */
    private array $activeEventChain;

    /** @var array<int, string> */
    private array $usedActionKeys;

    /**
     * @param array<int, array<string, mixed>> $activeEventChain
     * @param array<int, string> $usedActionKeys
     */
    public function __construct(array $activeEventChain = [], array $usedActionKeys = [])
    {
        $this->activeEventChain = array_values($activeEventChain);
        $this->usedActionKeys = array_values($usedActionKeys);
    }

    /** @param array<string, mixed> $power */
    public static function playsRemainingAfterUse(array $power, int $currentPlaysRemaining, bool $reinforced = false): int
    {
        if ($currentPlaysRemaining > 0) {
            return max(0, $currentPlaysRemaining - 1);
        }

        $totalPlays = max(1, (int) ($power['plays'] ?? 1));
        if ($reinforced) {
            $totalPlays *= 2;
        }

        return $totalPlays > 1 ? $totalPlays - 1 : 0;
    }

    public static function cooldownAfterUse(int $baseCooldown, int $playsRemainingAfterUse): int
    {
        return $playsRemainingAfterUse > 0 ? 0 : $baseCooldown;
    }

    /**
     * @param array<int, string> $triggerEvents
     *
     * Note: a positive $playsRemaining lets a multi-plays power chain its
     * remaining executions even if the power's own cooldown is already
     * pending (the cooldown was committed by the first play). The
     * usedActionKeys still blocks normal re-triggering, but a positive
     * playsRemaining means the same power explicitly has another execution.
     */
    public function canUseFreeAction(string $actionKey, array $triggerEvents, int $cooldown, int $playsRemaining = 0): bool
    {
        if ($playsRemaining > 0) {
            return true;
        }

        if ($cooldown > 0 && $playsRemaining <= 0) {
            return false;
        }

        if ($playsRemaining <= 0 && in_array($actionKey, $this->usedActionKeys, true)) {
            return false;
        }

        return $this->findMatchingEvent($triggerEvents) !== null;
    }

    /**
     * @param array<int, string> $triggerEvents
     * @param array<int, array<string, mixed>> $producedEvents
     * @return array{consumed_event: array<string, mixed>, cooldown: int, used_action_keys: array<int, string>, active_event_chain: array<int, array<string, mixed>>}
     */
    public function useFreeAction(
        string $actionKey,
        array $triggerEvents,
        int $currentCooldown,
        int $nextCooldown,
        array $producedEvents,
        int $playsRemaining = 0
    ): array {
        if (!$this->canUseFreeAction($actionKey, $triggerEvents, $currentCooldown, $playsRemaining)) {
            throw new InvalidArgumentException('Free action is not available.');
        }

        $consumedEvent = $this->findMatchingEvent($triggerEvents);
        if ($consumedEvent === null) {
            throw new LogicException('Free action availability changed during resolution.');
        }

        $this->usedActionKeys[] = $actionKey;
        $this->activeEventChain = array_values($producedEvents);

        return [
            'consumed_event' => $consumedEvent,
            'cooldown' => $nextCooldown,
            'used_action_keys' => $this->usedActionKeys,
            'active_event_chain' => $this->activeEventChain,
        ];
    }

    /**
     * @param array<int, string> $triggerEvents
     * @return array<string, mixed>|null
     */
    private function findMatchingEvent(array $triggerEvents): ?array
    {
        foreach ($this->activeEventChain as $event) {
            $eventType = $event['type'] ?? null;
            if (is_string($eventType) && in_array($eventType, $triggerEvents, true)) {
                return $event;
            }
        }

        return null;
    }
}
