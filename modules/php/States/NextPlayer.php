<?php

declare(strict_types=1);

namespace Bga\Games\killer\States;

use Bga\GameFramework\StateType;
use Bga\Games\killer\Game;

class NextPlayer extends \Bga\GameFramework\States\GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 90,
            type: StateType::GAME,
            updateGameProgression: true,
        );
    }

    public function onEnteringState(int $activePlayerId): string
    {
        $this->game->giveExtraTime($activePlayerId);
        $this->game->diceManager->Resetdice();

        // 1. Vérifier s'il reste au moins 2 joueurs vivants (PV >= 0) après la phase d'init
        $aliveCount = 0;
        $playerCount = $this->game->getPlayersNumber();
        for ($no = 1; $no <= $playerCount; $no++) {
            if ($this->game->bga->playerScore->get($no) >= 0) {
                $aliveCount++;
            }
        }

        if ($aliveCount <= 1 && !$this->game->bga->globals->get('isInitPhase', false)) {
            return EndScore::class;
        }

        // 2. Passer au prochain joueur vivant
        do {
            $this->game->activeNextPlayer();
            $nextPlayerNo = (int)$this->game->getActivePlayerNo();
        } while ($this->game->bga->playerScore->get($nextPlayerNo) < 0);

        return RollDice::class;
    }
}
