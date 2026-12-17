<?php

namespace Bga\Games\killer\States;

use Bga\GameFramework\Components\Counters\OutOfRangeCounterException;
use Bga\GameFramework\Components\Counters\UnknownPlayerException;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\killer\Game;

class ResolveRoll extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($this->game, id:5,type:StateType::GAME);

    }

    /**
     * @throws OutOfRangeCounterException
     * @throws UnknownPlayerException
     */
    public function onEnteringState(int $activePlayerNo): string
    {
        // 1. Si on est encore dans la phase de mise en place des PV initiaux
        if ($this->game->bga->globals->get('isInitPhase', true)) {
            return Initpv::class;
        }

        // 2. Tour normal : on calcule le total des dés verrouillés
        $total = $this->game->diceManager->gettotalvalue();

        if ($total < 11 || $total > 24) {
            $attackValue = ($total < 11) ? (11 - $total) : ($total - 24);
            $this->game->bga->globals->set('attackValue', $attackValue);
            return Attack::class;
        } elseif ($total === 11 || $total === 24) {
            // Régénération : gagne 1 à 6 PV
            $heal = bga_rand(1, 6);
            $this->game->bga->playerScore->inc($activePlayerNo, $heal);
        } else {
            // Attaque ratée : perd la différence avec 11 ou 24
            $damage = ($total <= 17) ? ($total - 11) : (24 - $total);
            $this->game->bga->playerScore->inc($activePlayerNo, -$damage);
        }
        $this->game->bga->notify->all('turnEnded', clienttranslate('${player_name} ends their turn'), [
            'playerNo' => $activePlayerNo,
        ]);

        return NextPlayer::class;
    }
}