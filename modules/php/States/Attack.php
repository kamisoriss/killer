<?php

declare(strict_types=1);

namespace Bga\Games\killer\States;

use Bga\GameFramework\Components\Counters\OutOfRangeCounterException;
use Bga\GameFramework\Components\Counters\UnknownPlayerException;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\killer\Game;

class Attack extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 30,
            type: StateType::ACTIVE_PLAYER,
        );
    }

    /**
     * @throws OutOfRangeCounterException
     * @throws UserException
     * @throws UnknownPlayerException
     */
    #[PossibleAction]
    public function actAttack(int $targetPlayerNo, int $activePlayerNo): string
    {
        // 1. Vérifier que la cible est valide (pas soi-même, et joueur encore en vie)
        if ($targetPlayerNo === $activePlayerNo) {
            throw new UserException(clienttranslate("You can't attack yourself."));
        }
        if ($this->game->bga->playerScore->get($targetPlayerNo) < 0) {
            throw new UserException(clienttranslate("This player has already been eliminated."));
        }

        // 2. Récupérer la valeur d'attaque enregistrée dans ResolveRoll (entre 1 et 6)
        $attackValue = (int)$this->game->bga->globals->get('attackValue', 0);

        // 3. Simuler les lancers d'attaque (tant qu'on sort au moins un dé égal à $attackValue)
        $this->game->diceManager->Resetdice();
        $matchingDiceCount = 0;

        do {
            $dices = $this->game->diceManager->LaunchDices();
            $hitsThisRoll = $dices->filter(fn($dice) => $dice->value === $attackValue);

            if (!$hitsThisRoll->isEmpty()) {
                $matchingDiceCount += $hitsThisRoll->count();
                // Verrouille les dés réussis et remet les autres dans POOL
                $this->game->diceManager->lockDices($hitsThisRoll, 1);

                // Si les 5 dés ont tous réussi, on les remet tous dans POOL pour continuer l'attaque !
                if ($this->game->diceManager->getPoolDice()->isEmpty()) {
                    $this->game->diceManager->Resetdice();
                }
            }
        } while (!$hitsThisRoll->isEmpty());

        // 4. Calculer et infliger les dégâts totaux à la cible
        $totalDamage = $matchingDiceCount * $attackValue;
        $this->game->bga->playerScore->inc($targetPlayerNo, -$totalDamage);

        // 5. Notifier tous les joueurs du résultat de l'attaque
        $this->game->bga->notify->all('playerAttacked', clienttranslate('${player_name} attack with ${attackValue} and inflicts ${damage} damages !'), [
            'playerNo' => $activePlayerNo,
            'targetPlayerNo' => $targetPlayerNo,
            'attackValue' => $attackValue,
            'damage' => $totalDamage,
        ]);

        return NextPlayer::class;
    }
    public function getArgs(): array
    {
        return [
            'attackValue' => (int)$this->game->bga->globals->get('attackValue', 0),
        ];
    }

}
