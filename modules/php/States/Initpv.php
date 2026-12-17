<?php
namespace Bga\Games\killer\States;
use Bga\GameFramework\Components\Counters\OutOfRangeCounterException;
use Bga\GameFramework\Components\Counters\UnknownPlayerException;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\killer\Game;

class Initpv extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 3,
            type: StateType::GAME,
        );
    }

    /**
     * @throws OutOfRangeCounterException
     * @throws UnknownPlayerException
     */
    public function onEnteringState(int $activePlayerNo): string
    {
        $pvinitial = $this->game->diceManager->gettotalvalue();
        $this->game->bga->playerScore->set($activePlayerNo, $pvinitial);

        // Si le joueur actif est le dernier joueur de la table, la phase d'initialisation est terminée !
        if ($activePlayerNo === $this->game->getPlayersNumber()) {
            $this->game->bga->globals->set('isInitPhase', false);
        }

        return NextPlayer::class;
    }

}