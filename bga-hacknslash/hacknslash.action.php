<?php
/**
 * Player action entry points for BGA Ajax calls.
 */

class action_hacknslash extends APP_GameAction
{
    public function __default()
    {
        if ($this->isArg('notifwindow')) {
            $this->view = 'common_notifwindow';
            $this->viewArgs['table'] = $this->getArg('table', AT_posint, true);
        } else {
            $this->view = 'hacknslash_hacknslash';
        }
    }

    public function actFrenzy()
    {
        self::setAjaxMode();
        $this->game->actFrenzy();
        self::ajaxResponse();
    }

    public function actMove()
    {
        self::setAjaxMode();
        $tileId = self::getArg('tile_id', AT_posint, true);
        $this->game->actMove($tileId);
        self::ajaxResponse();
    }

    public function actPlayCard()
    {
        self::setAjaxMode();
        $cardId = self::getArg('card_id', AT_posint, true);
        $payload = self::resolvePowerPayload();
        $this->game->actPlayCard($cardId, $payload);
        self::ajaxResponse();
    }

    public function actEndTurn()
    {
        self::setAjaxMode();
        $this->game->actEndTurn();
        self::ajaxResponse();
    }

    public function actChooseReward()
    {
        self::setAjaxMode();
        $mode = self::getArg('mode', AT_alphanum, true);
        $slot = self::getArg('slot', AT_posint, true);
        $powerKey = (string) self::getArg('power_key', AT_alphanum_dash, false, '');
        $this->game->actChooseReward($mode, $slot, $powerKey);
        self::ajaxResponse();
    }

    public function actSkipReward()
    {
        self::setAjaxMode();
        $this->game->actSkipReward();
        self::ajaxResponse();
    }

    public function actSkipFreeMove()
    {
        self::setAjaxMode();
        $this->game->actSkipFreeMove();
        self::ajaxResponse();
    }

    public function actSkipMainAction()
    {
        self::setAjaxMode();
        $this->game->actSkipMainAction();
        self::ajaxResponse();
    }

    /**
     * Build the optional payload that drives a power resolution.
     *
     * BGA's `getArg` does not natively support arrays, so we accept a
     * whitespace-separated list for `target_entity_ids`. Each scalar id stays a
     * positive integer; missing fields default to zero so the resolver can
     * apply its own defaults.
     *
     * @return array{target_entity_id:int, target_tile_id:int, selected_tile_id:int, target_entity_ids: list<int>}
     */
    private function resolvePowerPayload(): array
    {
        $targetEntityId = (int) self::getArg('target_entity_id', AT_posint, false, 0);
        $targetTileId = (int) self::getArg('target_tile_id', AT_posint, false, 0);
        $selectedTileId = (int) self::getArg('selected_tile_id', AT_posint, false, 0);
        $rawIds = (string) self::getArg('target_entity_ids', AT_alphanum, false, '');

        $targetEntityIds = [];
        if ($rawIds !== '') {
            foreach (preg_split('/\s+/', $rawIds) ?: [] as $value) {
                $value = trim($value);
                if ($value === '' || !ctype_digit($value)) {
                    continue;
                }
                $targetEntityIds[] = (int) $value;
            }
        }

        return [
            'violence' => (int) self::getArg('violence', AT_posint, false, 0),
            'impatience' => (int) self::getArg('impatience', AT_posint, false, 0),
            'target_entity_id' => $targetEntityId,
            'target_tile_id' => $targetTileId,
            'selected_tile_id' => $selectedTileId,
            'target_entity_ids' => $targetEntityIds,
        ];
    }
}
