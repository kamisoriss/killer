<?php

namespace Bga\Games\killer\States;

use Bga\GameFramework\Actions\Types\IntArrayParam;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\killer\Game;

class RollDice extends GameState
{
public function __construct(protected Game $game)
{
    parent::__construct(
        $game,
        id: 10,
        type: StateType::ACTIVE_PLAYER,
    );
}

    /**
     * @throws UserException
     */
    #[PossibleAction]
public function actRollDice(int $activePlayerNo): string
    {
        // Vérification d'erreur éventuelle
        if ($this->game->diceManager->getPoolDice()->isEmpty()) {
            throw new UserException("Aucun dé disponible à lancer.");
        }

        // Appel au DiceManager
        $dices = $this->game->diceManager->LaunchDices();

        // Notification aux joueurs
        $this->game->bga->notify->all('dicesRolled', clienttranslate('${player_name} lance les dés'), [
            'playerNo' => $activePlayerNo,
            'dices' => $dices->values(),
        ]);

        // Reste dans le même état pour permettre au joueur de choisir les dés à garder
        return RollDice::class;
    }

    /**
     * @throws UserException
     */
    #[PossibleAction]
    public function actLockDices(#[IntArrayParam] array $ids, int $activePlayerNo): string
    {
        // Vérification : le joueur doit choisir au moins 1 dé
        if (empty($ids)) {
            throw new UserException(clienttranslate("You must select at least one die to keep."));
        }

        // Récupérer les objets Dice correspondants aux $ids reçus
        $selectedDices = $this->game->diceManager->getLaunchedDice()->filter(
            fn($dice) => in_array($dice->id, $ids)
        );
        $this->game->diceManager->lockDices($selectedDices,1);
        // Notifier les joueurs
        $this->game->bga->notify->all('dicesLocked', clienttranslate('${player_name} garde ${count} dé(s)'), [
            'playerNo' => $activePlayerNo,
            'count' => $selectedDices->count(),
            'lockedDices' => $selectedDices->values(),
            'poolDices' => $this->game->diceManager->getPoolDice()->values(),
        ]);
        // Si tous les dés sont verrouillés -> passer à ResolveRoll ::class, sinon rester sur RollDices::class
        if ($this->game->diceManager->getPoolDice()->isEmpty()) {
            return ResolveRoll::class; // Tous les dés sont verrouillés -> on calcule le résultat !
        } else {
            return RollDice::class; // Il reste des dés dans POOL -> le joueur continue à lancer
        }
    }
}