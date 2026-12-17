<?php

declare(strict_types=1);

namespace Bga\Games\killer\States;

use Bga\GameFramework\GameResult\GameResult;
use Bga\GameFramework\StateType;
use Bga\Games\killer\Game;

class EndScore extends \Bga\GameFramework\States\GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($game, id: 98, type: StateType::GAME);
    }

    public function onEnteringState(): GameResult
    {
        return GameResult::individualRanking();
    }
}
