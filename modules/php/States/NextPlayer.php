<?php

declare(strict_types=1);

namespace Bga\Games\killer\States;

use Bga\GameFramework\Components\Counters\OutOfRangeCounterException;
use Bga\GameFramework\Components\Counters\UnknownPlayerException;
use Bga\GameFramework\StateType;
use Bga\Games\killer\Game;

class NextPlayer extends \Bga\GameFramework\States\GameState
{

    function __construct(
        protected Game $game,
    ) {
        parent::__construct($game,
            id: 90,
            type: StateType::GAME,
            updateGameProgression: true,
        );
    }

    /**
     * Game state action, example content.
     *
     * The onEnteringState method of state `nextPlayer` is called everytime the current game state is set to `nextPlayer`.
     */
    public function onEnteringState(int $activePlayerNo): string
    {
        $pvinitial = $this->game->diceManager->gettotalvalue();
        try {
            $this->game->bga->playerScore->set($activePlayerNo, $pvinitial);
        } catch (OutOfRangeCounterException|UnknownPlayerException $e) {

        }

        // Si le joueur actif est le dernier joueur de la table, la phase d'initialisation est terminée !
        if ($activePlayerNo === $this->game->getPlayersNumber()) {
            $this->game->bga->globals->set('isInitPhase', false);
        }

        return NextPlayer::class;
    }

}